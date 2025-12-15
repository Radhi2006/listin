<?php
require_once __DIR__ . "/../config/bootstrap.php";
require_login();

$user = current_user();
$table = user_table($user);
create_todos_table($table);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Task tidak valid.');
    redirect("index.php");
}

$stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
$stmt->execute([$id]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('error', 'Task tidak ditemukan.');
    redirect("index.php");
}

$flash = get_flash();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Assignment</title>
  <link rel="stylesheet" href="../assets/css/edit.css">
</head>
<body>

<div class="edit-card">
  <div class="edit-top">
    <span onclick="history.back()" style="cursor:pointer;">←</span>
    <span>Edit Assignment</span>
    <span style="opacity:.5;">📌</span>
  </div>

  <div class="edit-body">
    <?php if ($flash): ?>
      <div style="font-size:11px;font-weight:900;margin-bottom:8px;">
        <?= h($flash['msg']) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="../actions/update_task.php">
      <input type="hidden" name="id" value="<?= (int)$task['id'] ?>">
      <input type="hidden" name="from" value="edit">

      <div class="label">Title</div>
      <input class="input" name="title" value="<?= h($task['title']) ?>" required>

      <div class="row">
        <div style="flex:1; min-width:160px;">
          <div class="label">Due Date</div>
          <input class="input" type="date" name="due_date"
                 value="<?= $task['due_at'] ? h(date('Y-m-d', strtotime($task['due_at']))) : '' ?>">
        </div>
        <div style="flex:1; min-width:120px;">
          <div class="label">Time</div>
          <input class="input" type="time" name="due_time"
                 value="<?= $task['due_at'] ? h(date('H:i', strtotime($task['due_at']))) : '' ?>">
        </div>
        <div style="display:flex; align-items:end; gap:6px; padding-bottom:2px;">
          <input type="checkbox" name="is_completed" <?= (int)$task['is_completed']===1 ? 'checked' : '' ?>>
          <span style="font-size:11px;font-weight:900;">Done</span>
        </div>
      </div>

      <div class="row">
        <div style="flex:1;">
          <div class="label">Priority</div>
          <select class="input" name="priority">
            <?php
              $p = $task['priority'] ?? 'Medium';
              foreach (['Low','Medium','High'] as $opt):
            ?>
              <option value="<?= $opt ?>" <?= $p===$opt ? 'selected' : '' ?>><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="flex:1; text-align:right; align-self:end;">
          <button class="btn-save" type="submit">Save Changes</button>
        </div>
      </div>

      <div class="label">Notes</div>
      <textarea class="input" name="notes" style="min-height:70px;"><?= h((string)($task['notes'] ?? '')) ?></textarea>

    </form>
  </div>
</div>

</body>
</html>
