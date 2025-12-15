<?php
/**
 * ListIn - Dashboard (single-file safe version)
 * - Auto-detect config path
 * - Uses users table with per-user todos table
 * - Stable notifications (browser-time)
 *
 * Assumption:
 * - config.php creates $pdo (PDO) and session_start()
 * - users table columns minimal: id, username, password_plain, db_table, created_at
 */

// =====================
// Load config safely
// =====================
$try = [
  __DIR__ . '/../config.php',
  __DIR__ . '/../db.php',
  __DIR__ . '/../config/db.php',
];

$loaded = false;
foreach ($try as $p) {
  if (file_exists($p)) {
    require_once $p;
    $loaded = true;
    break;
  }
}
if (!$loaded) {
  die("Config file not found. Pastikan config.php ada di root project.");
}

// Ensure session
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// =====================
// Require PDO
// =====================
if (!isset($pdo)) {
  die("Koneksi PDO (\$pdo) tidak ditemukan dari config.php.");
}

// =====================
// Helpers
// =====================
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($u){ header("Location: $u"); exit; }

function normalize_date($date){
  $date = trim((string)$date);
  if ($date === '') return null;

  // YYYY-MM-DD
  if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return $date;

  // DD/MM/YYYY
  if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $date)) {
    $dt = DateTime::createFromFormat('d/m/Y', $date);
    if ($dt) return $dt->format('Y-m-d');
  }

  // DD-MM-YYYY
  if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) {
    $dt = DateTime::createFromFormat('d-m-Y', $date);
    if ($dt) return $dt->format('Y-m-d');
  }

  return null;
}
function normalize_time($time){
  $time = trim((string)$time);
  if ($time === '') return null;

  if (preg_match('/^\d{2}:\d{2}$/', $time)) return $time;
  if (preg_match('/^\d{2}\.\d{2}$/', $time)) return str_replace('.', ':', $time);

  return null;
}
function combine_due($date, $time){
  $d = normalize_date($date);
  $t = normalize_time($time);
  if (!$d || !$t) return null;

  $dt = DateTime::createFromFormat('Y-m-d H:i', "$d $t");
  if (!$dt) return null;

  return $dt->format('Y-m-d H:i:s');
}

function ensure_todos_table(PDO $pdo, $table){
  if (!preg_match('/^todos_u_\d+$/', $table)) {
    die("Nama tabel todo tidak valid.");
  }

  // create (new schema)
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS `$table` (
      id INT AUTO_INCREMENT PRIMARY KEY,
      title VARCHAR(200) NOT NULL,
      notes TEXT NULL,
      due_at DATETIME NULL,
      priority ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
      is_completed TINYINT(1) NOT NULL DEFAULT 0,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  ");

  // migrate old schema (kalau tabel sudah terlanjur dibuat versi lama)
  $cols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
  $names = array_column($cols, 'Field');

  if (!in_array('priority', $names, true)) {
    $pdo->exec("ALTER TABLE `$table` ADD COLUMN priority ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium' AFTER due_at");
  }
  if (!in_array('updated_at', $names, true)) {
    $pdo->exec("ALTER TABLE `$table` ADD COLUMN updated_at DATETIME NULL AFTER created_at");
  }
}

// =====================
// Auth guard
// =====================
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
  // fallback redirect
  if (file_exists(__DIR__ . '/../auth/login.php')) {
    redirect('../auth/login.php');
  }
  redirect('../index.php');
}

// =====================
// Load user
// =====================
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
  session_destroy();
  redirect('../index.php');
}

// Determine user's table
$db_table = $user['db_table'] ?? '';
if (!$db_table || !preg_match('/^todos_u_\d+$/', $db_table)) {
  $db_table = "todos_u_" . (int)$user['id'];
  $up = $pdo->prepare("UPDATE users SET db_table = ? WHERE id = ?");
  $up->execute([$db_table, $user['id']]);
}

ensure_todos_table($pdo, $db_table);

// =====================
// Actions (simple routing)
// =====================
$flash = null;

// Add task
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
  $title = trim($_POST['title'] ?? '');
  $due_date = $_POST['due_date'] ?? '';
  $due_time = $_POST['due_time'] ?? '';

  if ($title === '') {
    $flash = "Judul tidak boleh kosong.";
  } else {
    $filled_date = trim((string)$due_date) !== '';
    $filled_time = trim((string)$due_time) !== '';

    if (($filled_date && !$filled_time) || (!$filled_date && $filled_time)) {
      $flash = "Untuk reminder, isi Due Date dan Time sekaligus.";
    } else {
      $due_at = null;
      if ($filled_date && $filled_time) {
        $due_at = combine_due($due_date, $due_time);
        if ($due_at === null) {
          $flash = "Format tanggal/jam tidak valid.";
        }
      }

      if ($flash === null) {
        $ins = $pdo->prepare("INSERT INTO `$db_table` (title, due_at) VALUES (?, ?)");
        $ins->execute([$title, $due_at]);
        redirect("index.php");
      }
    }
  }
}

// Toggle done
if (($_GET['action'] ?? '') === 'toggle' && isset($_GET['id'])) {
  $id = (int)$_GET['id'];
  $pdo->prepare("UPDATE `$db_table` SET is_completed = 1 - is_completed WHERE id = ?")->execute([$id]);
  redirect("index.php");
}

// Delete
if (($_GET['action'] ?? '') === 'delete' && isset($_GET['id'])) {
  $id = (int)$_GET['id'];
  $pdo->prepare("DELETE FROM `$db_table` WHERE id = ?")->execute([$id]);
  redirect("index.php");
}

// =====================
// Fetch tasks
// =====================
$q = trim($_GET['q'] ?? '');

if ($q !== '') {
  $st = $pdo->prepare("
    SELECT * FROM `$db_table`
    WHERE title LIKE ? OR notes LIKE ?
    ORDER BY is_completed ASC, due_at IS NULL ASC, due_at ASC, id DESC
  ");
  $like = "%$q%";
  $st->execute([$like, $like]);
  $tasks = $st->fetchAll(PDO::FETCH_ASSOC);
} else {
  $tasks = $pdo->query("
    SELECT * FROM `$db_table`
    ORDER BY is_completed ASC, due_at IS NULL ASC, due_at ASC, id DESC
  ")->fetchAll(PDO::FETCH_ASSOC);
}
// =====================
// EDF Priority Badge (display-only)
// High  : task dengan deadline paling dekat (termasuk kalau ada yang sama waktunya)
// Medium: 3 task setelahnya
// Low   : sisanya / task tanpa due
// =====================
$edfById = [];
$pendingDue = [];

foreach ($tasks as $t) {
  if ((int)$t['is_completed'] === 0 && !empty($t['due_at'])) {
    $pendingDue[] = $t;
  }
}

usort($pendingDue, fn($a,$b) => strtotime($a['due_at']) <=> strtotime($b['due_at']));

if ($pendingDue) {
  $firstDue = $pendingDue[0]['due_at'];

  // High = semua yang due_at-nya sama dengan yang paling cepat (tie)
  $i = 0;
  for (; $i < count($pendingDue); $i++) {
    if ($pendingDue[$i]['due_at'] === $firstDue) {
      $edfById[(int)$pendingDue[$i]['id']] = 'High';
    } else {
      break;
    }
  }

  // Medium = 3 task setelah High
  for ($j = $i; $j < min($i + 3, count($pendingDue)); $j++) {
    $edfById[(int)$pendingDue[$j]['id']] = 'Medium';
  }

  // Low = sisanya
  for ($j = $i + 3; $j < count($pendingDue); $j++) {
    $edfById[(int)$pendingDue[$j]['id']] = 'Low';
  }
}


// Stats
$total = count($tasks);
$completed = 0;
$incomplete = 0;
foreach ($tasks as $t) {
  ((int)$t['is_completed'] === 1) ? $completed++ : $incomplete++;
}

// =====================
// Fetch due tasks for notification
// =====================
$st = $pdo->prepare("
  SELECT id, title, due_at
  FROM `$db_table`
  WHERE is_completed = 0 AND due_at IS NOT NULL
  ORDER BY due_at ASC
");
$st->execute();
$due_tasks_for_js = $st->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ListIn - Dashboard</title>
  <style>
    :root{
      --bg:#eafff8;
      --card:#ffffff;
      --line:rgba(0,0,0,.12);
      --accent:#1aa88b;
      --danger:#ff4b4b;
      --highlight:#67b6ff;
      --text:#0b1a16;
    }
    *{box-sizing:border-box}
    body{
      margin:0; font-family:system-ui, Arial, sans-serif;
      background:var(--bg); color:var(--text);
    }
    .wrap{
      width:min(1100px, 95vw);
      margin:14px auto 40px;
      background:#fbfffd;
      border:3px solid #a7f0dc;
      padding:12px 12px 18px;
    }
    .topbar{
      display:flex; align-items:center; justify-content:space-between;
      gap:10px; padding:4px 6px 10px;
    }
    .title{font-weight:900; font-size:14px}
    .right{
      display:flex; align-items:center; gap:8px;
    }
    .pill{
      padding:4px 10px; border-radius:999px;
      border:2px solid var(--line); background:#f2f2f2;
      font-size:11px; font-weight:800;
    }
    .btn-logout{
      padding:4px 12px; border-radius:999px;
      background:var(--danger); color:#fff;
      font-size:11px; font-weight:900; border:none; cursor:pointer;
    }
    .stats{
      display:grid; grid-template-columns:repeat(3,1fr);
      gap:10px; margin:6px 0 10px;
    }
    .stat-pill{
      display:flex; justify-content:space-between; align-items:center;
      padding:6px 10px; border-radius:999px;
      border:2px solid var(--line); background:#fff;
      font-size:11px; font-weight:800;
    }
    .panels{
      display:grid; grid-template-columns:1fr 1fr; gap:12px;
      margin-bottom:8px;
    }
    @media (max-width: 900px){
      .panels{grid-template-columns:1fr}
      .stats{grid-template-columns:1fr}
    }
    .panel{
      border:2px solid var(--line); border-radius:12px;
      background:#f7f7f7; padding:10px;
    }
    .panel h4{margin:0 0 8px; font-size:12px}
    .row{display:flex; gap:8px; flex-wrap:wrap}
    .input{
      padding:6px 8px; border-radius:6px; border:2px solid var(--line);
      font-size:11px; background:#fff; min-width:120px;
    }
    .btn{
      padding:6px 10px; border-radius:6px; border:2px solid #0d2b24;
      background:#c9f6e9; font-size:11px; font-weight:900; cursor:pointer;
    }
    .btn-add{background:#2fb59a; color:#fff; border-color:#0c6d5b}
    table{width:100%; border-collapse:collapse; font-size:11px}
    th, td{padding:8px 6px; border-top:1px solid rgba(0,0,0,.08)}
    th{border-top:none; text-align:left}
    .action a{margin-right:8px; text-decoration:none; font-weight:900}
    .badge-done{
      display:inline-block; margin-left:6px;
      padding:2px 8px; border-radius:999px;
      background:#e6fff7; border:1px solid #9fead6;
      font-size:9px; font-weight:900; color:#0c6d5b;
    }
    .badge-prio{
  display:inline-block; margin-left:6px;
  padding:2px 8px; border-radius:999px;
  font-size:9px; font-weight:900;
  border:1px solid var(--line);
  background:#fff;
}
.badge-prio.high{
  background: rgba(255,75,75,.12);
  border-color: rgba(255,75,75,.35);
  color:#b91c1c;
}
.badge-prio.medium{
  background: rgba(26,168,139,.14);
  border-color: rgba(26,168,139,.35);
  color:#0c6d5b;
}
.badge-prio.low{
  background: rgba(0,0,0,.05);
  border-color: rgba(0,0,0,.12);
  color:#334155;
}
.badge-prio.nodue{
  background: rgba(0,0,0,.03);
  border-color: rgba(0,0,0,.08);
  color:#64748b;
}

    tr.row-highlight td{
      background: var(--highlight);
      font-weight:900;
    }

    /* Reminder modal */
    #reminderOverlay{
      position:fixed; inset:0;
      background: rgba(0,0,0,.10);
      display:none; align-items:center; justify-content:center;
      padding:12px; z-index:9999;
    }
    #reminderCard{
      width:min(620px, 96vw);
      background:#ccf7ea;
      border:2px solid rgba(0,0,0,.2);
      border-radius:14px;
      box-shadow:0 12px 28px rgba(0,0,0,.18);
      overflow:hidden;
    }
    #reminderHeader{
      display:flex; align-items:center; gap:8px;
      padding:10px 14px; font-weight:900;
      background:#dffbf3;
      border-bottom:2px solid rgba(0,0,0,.15);
    }
    #reminderBody{padding:16px 18px 18px;}
    .rem-grid{
      display:grid; grid-template-columns:1.2fr 1fr;
      gap:14px 18px;
    }
    @media (max-width: 600px){
      .rem-grid{grid-template-columns:1fr;}
    }
    .rem-label{font-size:12px; font-weight:900; margin-bottom:6px;}
    .rem-input{
      width:100%; padding:8px 10px;
      border-radius:8px; border:2px solid rgba(0,0,0,.2);
      background:#fff; font-weight:700;
    }
    .rem-actions{
      display:flex; gap:10px; margin-top:14px;
    }
    .rem-btn{
      padding:8px 16px; border-radius:10px;
      border:2px solid #0d2b24;
      background:#23b497; color:#fff;
      font-weight:900; cursor:pointer; min-width:140px;
    }
    .rem-btn.secondary{background:#1aa88b;}
  </style>
</head>
<body>

<div class="wrap">
  <div class="topbar">
    <div class="title">Dashboard</div>
    <div class="right">
        <a href="notif_settings.php" class="pill">Notifikasi</a>

      <span class="pill">👤 <?= h($user['username']) ?></span>
      <a href="../auth/logout.php"><button class="btn-logout">Logout</button></a>
    </div>
  </div>
  

  <?php if ($flash): ?>
    <div style="margin:6px 0 10px; font-size:11px; font-weight:900; color:#b91c1c;">
      <?= h($flash) ?>
    </div>
  <?php endif; ?>

  <div class="stats">
    <div class="stat-pill"><span>Total Task</span><span><?= (int)$total ?></span></div>
    <div class="stat-pill"><span>Incomplete</span><span><?= (int)$incomplete ?></span></div>
    <div class="stat-pill"><span>Completed</span><span><?= (int)$completed ?></span></div>
  </div>

  <div class="panels">
    <div class="panel">
      <h4>Add Task</h4>
      <form method="post">
        <input type="hidden" name="action" value="add">
        <div class="row">
          <input class="input" name="title" placeholder="What do you want to do?" required style="flex:1; min-width:180px;">
          <input class="input" type="date" name="due_date">
          <input class="input" type="time" name="due_time">
          <button class="btn btn-add" type="submit">Add</button>
        </div>
      </form>
    </div>

    <div class="panel">
      <h4>Search</h4>
      <form method="get">
        <div class="row">
          <input class="input" name="q" placeholder="Search Title..." value="<?= h($q) ?>" style="flex:1; min-width:160px;">
          <button class="btn" type="submit">Search</button>
          <?php if ($q !== ''): ?>
            <a class="btn" href="index.php" style="text-decoration:none;">Reset</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div style="border-top:2px solid var(--line); margin-top:10px;"></div>

  <table>
    <thead>
      <tr>
        <th>Status</th>
        <th>Title</th>
        <th>Due</th>
        <th>Create</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$tasks): ?>
      <tr><td colspan="5">Belum ada tugas.</td></tr>
    <?php else: ?>
      <?php foreach ($tasks as $t): ?>
        <?php
          $highlight = false;
          if ($q !== '') {
            $highlight = (stripos($t['title'] ?? '', $q) !== false) || (stripos($t['notes'] ?? '', $q) !== false);
          }
        ?>
        <tr class="<?= $highlight ? 'row-highlight' : '' ?>">
          <td>
            <a href="index.php?action=toggle&id=<?= (int)$t['id'] ?>">✔</a>
          </td>
          <td>
  <?= h($t['title']) ?>

  <?php if ((int)$t['is_completed'] === 1): ?>
    <span class="badge-done">Done</span>
  <?php else: ?>
    <?php
      $id = (int)$t['id'];
      if (!empty($t['due_at'])) {
        $p = $edfById[$id] ?? 'Low';
        $cls = strtolower($p); // high/medium/low
      } else {
        $p = 'No Due';
        $cls = 'nodue';
      }
    ?>
    <span class="badge-prio <?= $cls ?>"><?= h($p) ?></span>
  <?php endif; ?>
</td>

          <td>
            <?= $t['due_at'] ? h(date('Y-m-d H:i', strtotime($t['due_at']))) : '-' ?>
          </td>
          <td>
            <?= h(date('Y-m-d H:i', strtotime($t['created_at']))) ?>
          </td>
          <td class="action">
            <a href="edit.php?id=<?= (int)$t['id'] ?>">✏</a>
            <a href="index.php?action=delete&id=<?= (int)$t['id'] ?>" onclick="return confirm('Hapus tugas ini?')">🗑</a>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- REMINDER MODAL -->
<div id="reminderOverlay">
  <div id="reminderCard">
    <div id="reminderHeader">🔔 REMINDER</div>
    <div id="reminderBody">
      <div class="rem-grid">
        <div style="grid-column: 1 / -1;">
          <div class="rem-label">Title</div>
          <div id="remTitle" class="rem-input" style="background:#f4fffb;"></div>
        </div>
        <div>
          <div class="rem-label">Due Date</div>
          <input id="remDate" class="rem-input" type="date" disabled>
        </div>
        <div>
          <div class="rem-label">Time</div>
          <input id="remTime" class="rem-input" type="time" disabled>
        </div>
      </div>

      <div class="rem-actions">
        <button id="remMarkDone" class="rem-btn">Mark as done</button>
        <button id="remStop" class="rem-btn secondary">Stop</button>
      </div>
    </div>
  </div>
</div>

<script>
  const DUE_TASKS = <?= json_encode($due_tasks_for_js, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const LISTIN_USER_ID = <?= (int)$user['id'] ?>;
</script>

<script>
  const overlay = document.getElementById("reminderOverlay");
  const titleEl = document.getElementById("remTitle");
  const dateEl  = document.getElementById("remDate");
  const timeEl  = document.getElementById("remTime");
  const markBtn = document.getElementById("remMarkDone");
  const stopBtn = document.getElementById("remStop");

  let currentTaskId = null;

  // Simple beep
  let audioCtx = null;
  let beepTimer = null;

  function startBeep() {
    try {
      if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      if (beepTimer) return;
      beepTimer = setInterval(() => {
        const osc  = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = "sine";
        osc.frequency.value = 880;
        gain.gain.value = 0.08;
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        setTimeout(() => {
          osc.stop();
          osc.disconnect();
          gain.disconnect();
        }, 180);
      }, 700);
    } catch (e) {}
  }
  function stopBeep() {
    if (beepTimer) {
      clearInterval(beepTimer);
      beepTimer = null;
    }
  }

  function showReminder(task) {
    currentTaskId = task.id;
    titleEl.textContent = task.title;

    const d = new Date(String(task.due_at).replace(" ", "T"));
    if (!isNaN(d.getTime())) {
      dateEl.value = d.toISOString().slice(0,10);
      timeEl.value = d.toTimeString().slice(0,5);
    } else {
      dateEl.value = "";
      timeEl.value = "";
    }

    overlay.style.display = "flex";
    startBeep();
  }

  function hideReminder() {
    overlay.style.display = "none";
    stopBeep();
  }

  stopBtn.addEventListener("click", hideReminder);
  overlay.addEventListener("click", (e)=>{ if(e.target === overlay) hideReminder(); });

  markBtn.addEventListener("click", () => {
    if (!currentTaskId) return;
    window.location.href = "index.php?action=toggle&id=" + currentTaskId;
  });

  const key = "listin_notified_u_" + LISTIN_USER_ID;

  function getNotifiedMap() {
    try { return JSON.parse(localStorage.getItem(key) || "{}"); }
    catch(e){ return {}; }
  }
  function setNotifiedMap(map) {
    localStorage.setItem(key, JSON.stringify(map));
  }

  function checkDue() {
    if (!Array.isArray(DUE_TASKS) || !DUE_TASKS.length) return;

    const now = Date.now();
    const notified = getNotifiedMap();

    for (const t of DUE_TASKS) {
      if (!t.due_at) continue;

      const dueMs = new Date(String(t.due_at).replace(" ", "T")).getTime();
      if (isNaN(dueMs)) continue;

      // ✅ Robust: begitu lewat waktu, boleh muncul
      if (dueMs <= now && !notified[t.id]) {
        notified[t.id] = true;
        setNotifiedMap(notified);
        showReminder(t);
        break;
      }
    }
  }

  checkDue();
  setInterval(checkDue, 15000);
</script>

</body>
</html>
