<?php
/**
 * dashboard/notif_settings.php
 * Pengaturan notifikasi ListIn
 * - Path sesuai struktur kamu: config/bootstrap.php
 * - Fitur:
 *   1) Toggle ON/OFF
 *   2) Mode beep default
 *   3) Custom audio:
 *      a) Upload ke server (folder uploads/notif/u_{user})
 *      b) File lokal (DataURL localStorage)
 *      c) URL
 *   4) Volume + Test play
 *
 * Catatan:
 * - File ini TIDAK butuh akses DB untuk bekerja.
 * - Hanya butuh session user_id untuk path upload per user.
 */

require_once __DIR__ . '/../config/bootstrap.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Guard login (sesuaikan kalau project kamu pakai key session lain)
if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];
$uname = $_SESSION['username'] ?? 'User';

// ================================
// Upload handler
// ================================
$uploadError  = '';
$uploadNotice = '';
$uploadedUrl  = '';
$uploadedName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_audio'])) {
    if (!isset($_FILES['audio']) || $_FILES['audio']['error'] !== UPLOAD_ERR_OK) {
        $uploadError = 'Gagal membaca file audio.';
    } else {
        $f = $_FILES['audio'];

        // Max 4MB
        $maxBytes = 4 * 1024 * 1024;
        if ($f['size'] > $maxBytes) {
            $uploadError = 'File terlalu besar. Maksimal 4MB.';
        } else {
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            $allowedExt = ['mp3','wav','ogg','m4a','aac'];

            if (!in_array($ext, $allowedExt, true)) {
                $uploadError = 'Format tidak didukung. Gunakan mp3/wav/ogg/m4a/aac.';
            } else {
                // Folder upload di ROOT project: /uploads/notif/u_{uid}
                $baseAbs = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'uploads'
                         . DIRECTORY_SEPARATOR . 'notif'
                         . DIRECTORY_SEPARATOR . 'u_' . $uid;

                if (!is_dir($baseAbs)) {
                    @mkdir($baseAbs, 0755, true);
                }

                if (!is_dir($baseAbs)) {
                    $uploadError = 'Gagal membuat folder upload. Cek permission.';
                } else {
                    $baseName = pathinfo($f['name'], PATHINFO_FILENAME);
                    $baseName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $baseName);
                    if ($baseName === '') $baseName = 'audio';

                    $newName = $baseName . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $destAbs = $baseAbs . DIRECTORY_SEPARATOR . $newName;

                    if (move_uploaded_file($f['tmp_name'], $destAbs)) {
                        // URL relatif dari folder /dashboard
                        // => ../uploads/notif/u_{uid}/file.ext
                        $uploadedUrl  = '../uploads/notif/u_' . $uid . '/' . $newName;
                        $uploadedName = $f['name'];
                        $uploadNotice = 'Upload berhasil. Audio server siap dipakai.';
                    } else {
                        $uploadError = 'Upload gagal dipindahkan. Cek permission folder uploads/.';
                    }
                }
            }
        }
    }
}

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pengaturan Notifikasi</title>

<link rel="stylesheet" href="../assets/css/dashboard.css">

<style>
/* Fallback style kalau dashboard.css kamu tidak mendefinisikan komponen ini */
.settings-wrap{
  max-width: 980px;
  margin: 20px auto 40px;
  background: #f8fffd;
  border: 2px solid rgba(0,0,0,.12);
  border-radius: 14px;
  padding: 18px 18px 24px;
}
.settings-top{
  display:flex; flex-wrap:wrap;
  align-items:center; justify-content:space-between;
  gap:10px; margin-bottom: 12px;
}
.badge-user{
  padding: 6px 10px;
  border-radius: 999px;
  background: #eafff8;
  border: 1px solid rgba(0,0,0,.12);
  font-weight: 700;
  font-size: 12px;
}
.msg{
  padding: 10px 12px;
  border-radius: 10px;
  margin: 10px 0 14px;
  font-size: 12px;
  font-weight: 700;
}
.msg.ok{
  background: #dcfce7;
  border: 1px solid #86efac;
  color: #14532d;
}
.msg.err{
  background: #fee2e2;
  border: 1px solid #fca5a5;
  color: #7f1d1d;
}
.block{
  background:#ffffff;
  border:1px solid rgba(0,0,0,.10);
  border-radius: 12px;
  padding: 14px;
}
.block h3{
  margin: 0 0 10px;
  font-size: 14px;
}
.row{
  display:flex; flex-wrap:wrap;
  gap: 10px; align-items:center;
}
.btn-soft{
  padding: 8px 12px;
  border-radius: 10px;
  border: 1px solid rgba(0,0,0,.18);
  background: #f1f5f9;
  cursor:pointer;
  font-weight:700;
  font-size: 12px;
}
.btn-green{
  background: #22c55e;
  border-color: #16a34a;
  color: white;
}
.input{
  padding: 8px 10px;
  border-radius: 10px;
  border: 1px solid rgba(0,0,0,.18);
  background: white;
  font-size: 12px;
  min-width: 260px;
}
.hint{
  font-size: 11px;
  opacity: .7;
}
.divider{
  height: 1px;
  background: rgba(0,0,0,.08);
  margin: 12px 0;
}
</style>
</head>
<body>

<div class="settings-wrap">
  <div class="settings-top">
    <div class="row">
      <strong>Pengaturan Notifikasi</strong>
      <span class="badge-user">👤 <?= htmlspecialchars($uname) ?></span>
    </div>
    <div class="row">
      <a class="btn-soft" href="index.php">← Kembali ke Dashboard</a>
    </div>
  </div>

  <?php if ($uploadNotice): ?>
    <div class="msg ok"><?= htmlspecialchars($uploadNotice) ?></div>
  <?php endif; ?>
  <?php if ($uploadError): ?>
    <div class="msg err"><?= htmlspecialchars($uploadError) ?></div>
  <?php endif; ?>

  <!-- ===== Block: Toggle + Mode ===== -->
  <div class="block">
    <h3>Mode & Status</h3>
    <div class="row">
      <label class="btn-soft">
        <input type="radio" name="mode" value="beep">
        Beep (default)
      </label>
      <label class="btn-soft">
        <input type="radio" name="mode" value="custom">
        Audio kustom
      </label>

      <span style="margin-left:auto;font-weight:800;font-size:12px">
        Status: <span id="enabledTxt">Off</span>
      </span>
      <button class="btn-soft btn-green" id="toggleOn" type="button">Toggle On/Off</button>
    </div>

    <div class="divider"></div>

    <div class="row">
      <label style="font-weight:800;font-size:12px">Volume</label>
      <input id="vol" type="range" min="0" max="100" value="70">
      <button class="btn-soft" id="testPlay" type="button">Tes Putar</button>
      <span class="hint">Volume ini dipakai di dashboard saat reminder.</span>
    </div>
  </div>

  <div class="divider"></div>

  <!-- ===== Block: Upload Server ===== -->
  <div class="block">
    <h3>Upload Audio ke Server</h3>
    <div class="hint">
      Audio akan disimpan di folder <b>/uploads/notif/u_<?= $uid ?></b> dan bisa dipakai lintas perangkat (kalau file ikut tersinkron di hosting).
    </div>

    <form class="row" method="post" enctype="multipart/form-data" style="margin-top:10px">
      <input type="hidden" name="upload_audio" value="1">
      <label class="btn-soft" style="cursor:pointer">
        Pilih audio
        <input type="file" name="audio" accept="audio/*" required style="display:none">
      </label>
      <button class="btn-soft btn-green" type="submit">Upload</button>
      <span class="hint">Max 4MB • mp3/wav/ogg/m4a/aac</span>
    </form>
  </div>

  <div class="divider"></div>

  <!-- ===== Block: Local File (DataURL) ===== -->
  <div class="block">
    <h3>File Lokal (tersimpan di perangkat)</h3>
    <div class="row">
      <label class="btn-soft" style="cursor:pointer">
        Pilih audio lokal
        <input id="audioFileLocal" type="file" accept="audio/*" style="display:none">
      </label>
      <span class="hint">Ini mode cepat untuk testing. Audio tersimpan di localStorage device ini.</span>
    </div>
  </div>

  <div class="divider"></div>

  <!-- ===== Block: URL Audio ===== -->
  <div class="block">
    <h3>Gunakan URL Audio</h3>
    <div class="row">
      <input id="audioUrl" class="input" type="url" placeholder="Tempel URL audio (mp3/ogg/wav)">
      <button class="btn-soft" id="saveUrl" type="button">Simpan URL</button>
      <span class="hint">Kalau kamu punya link audio online.</span>
    </div>
  </div>

  <div class="divider"></div>

  <!-- ===== Block: Info ===== -->
  <div class="block">
    <h3>Info Audio Aktif</h3>
    <div class="row">
      <span style="font-weight:800;font-size:12px">Nama audio:</span>
      <span id="audioName" class="hint">-</span>
    </div>
    <div class="row">
      <span style="font-weight:800;font-size:12px">Sumber:</span>
      <span id="audioSource" class="hint">-</span>
    </div>
  </div>

</div>

<?php if ($uploadedUrl): ?>
<script>
  // hasil upload terbaru (dikirim ke JS)
  window.__LISTIN_UPLOADED_AUDIO__ = <?= json_encode([
    'url'  => $uploadedUrl,
    'name' => $uploadedName ?: basename($uploadedUrl),
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<?php endif; ?>

<script>
/**
 * Sistem preferensi audio yang dipakai dashboard:
 * key: todo_sound_pref_v2
 * shape:
 * {
 *   enabled: bool,
 *   mode: "beep"|"custom",
 *   srcType: "server"|"data"|"url"|null,
 *   src: string,
 *   volume: 0..1,
 *   name: string
 * }
 */
const PREF_KEY = 'todo_sound_pref_v2';

// Load pref
let pref = { enabled:false, mode:'beep', srcType:null, src:'', volume:0.7, name:'' };
try {
  const p = JSON.parse(localStorage.getItem(PREF_KEY) || '{}');
  Object.assign(pref, p || {});
} catch(e) {}

// Elements
const radios = [...document.querySelectorAll('input[name="mode"]')];
const enabledTxt = document.getElementById('enabledTxt');
const toggleOn = document.getElementById('toggleOn');

const audioFileLocal = document.getElementById('audioFileLocal');
const audioUrl = document.getElementById('audioUrl');
const saveUrl = document.getElementById('saveUrl');

const vol = document.getElementById('vol');
const testPlay = document.getElementById('testPlay');

const audioName = document.getElementById('audioName');
const audioSource = document.getElementById('audioSource');

// Audio element for test
let audioEl = new Audio();
audioEl.preload = 'auto';

function savePref(){
  localStorage.setItem(PREF_KEY, JSON.stringify(pref));
}

function applyAudioToTester(){
  audioEl.volume = pref.volume ?? 0.7;
  if (pref.mode === 'custom' && pref.src) {
    audioEl.src = pref.src;
  } else {
    audioEl.src = '';
  }
}

function syncUI(){
  enabledTxt.textContent = pref.enabled ? 'On' : 'Off';
  radios.forEach(r => r.checked = (r.value === pref.mode));

  vol.value = Math.round((pref.volume ?? 0.7) * 100);

  audioName.textContent = pref.name || (pref.src ? 'Audio kustom' : '-');
  audioSource.textContent = pref.srcType || (pref.mode === 'beep' ? 'beep' : '-');

  if (pref.srcType === 'url') {
    audioUrl.value = pref.src || '';
  }

  applyAudioToTester();
}

// If upload happened, set pref automatically
if (window.__LISTIN_UPLOADED_AUDIO__) {
  const up = window.__LISTIN_UPLOADED_AUDIO__;
  pref.srcType = 'server';
  pref.src = up.url;
  pref.name = up.name || 'Audio server';
  pref.mode = 'custom';
  // optional auto-enable
  // pref.enabled = true;
  savePref();
}

// Toggle
toggleOn.addEventListener('click', () => {
  pref.enabled = !pref.enabled;
  savePref();
  syncUI();
});

// Mode change
radios.forEach(r => r.addEventListener('change', () => {
  pref.mode = r.value;
  savePref();
  syncUI();
}));

// Local file -> DataURL
audioFileLocal.addEventListener('change', () => {
  const f = audioFileLocal.files?.[0];
  if (!f) return;

  if (f.size > 4 * 1024 * 1024) {
    alert('File terlalu besar (>4MB).');
    return;
  }

  const rd = new FileReader();
  rd.onload = () => {
    pref.srcType = 'data';
    pref.src = rd.result;
    pref.name = f.name;
    pref.mode = 'custom';
    savePref();
    syncUI();
    alert('Audio lokal tersimpan di perangkat ini.');
  };
  rd.readAsDataURL(f);
});

// URL audio
saveUrl.addEventListener('click', () => {
  const url = audioUrl.value.trim();
  if (!url) { alert('URL kosong'); return; }

  pref.srcType = 'url';
  pref.src = url;
  pref.name = url.split('/').pop() || 'URL audio';
  pref.mode = 'custom';
  savePref();
  syncUI();
  alert('URL audio disimpan.');
});

// Volume
vol.addEventListener('input', () => {
  pref.volume = Math.max(0, Math.min(1, vol.value / 100));
  savePref();
  applyAudioToTester();
});

// Test play
testPlay.addEventListener('click', () => {
  if (pref.mode === 'custom' && pref.src) {
    audioEl.currentTime = 0;
    audioEl.play().catch(() => {});
    return;
  }

  // fallback beep test
  try {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    const o = ctx.createOscillator();
    const g = ctx.createGain();
    o.type = 'sine';
    o.frequency.value = 880;

    o.connect(g);
    g.connect(ctx.destination);

    const now = ctx.currentTime;
    g.gain.value = 0.0001;
    g.gain.exponentialRampToValueAtTime(pref.volume || 0.7, now + 0.02);
    g.gain.exponentialRampToValueAtTime(0.0001, now + 0.35);

    o.start();
    o.stop(now + 0.38);
  } catch(e) {}
});

// Init
syncUI();
</script>

</body>
</html>
