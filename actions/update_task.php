<?php
require_once __DIR__ . "/../config/bootstrap.php";
require_login();

$user = current_user();
$table = user_table($user);
create_todos_table($table);

$id = (int)($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$notes = trim($_POST['notes'] ?? '');
$due_date = $_POST['due_date'] ?? '';
$due_time = $_POST['due_time'] ?? '';
$priority = $_POST['priority'] ?? 'Medium';
$is_completed = isset($_POST['is_completed']) ? 1 : 0;
$from = $_POST['from'] ?? '';

if ($id <= 0 || $title === '') {
    set_flash('error', 'Data update tidak valid.');
    redirect("../dashboard/index.php");
}

if (!in_array($priority, ['Low','Medium','High'], true)) {
    $priority = 'Medium';
}

$filled_date = trim((string)$due_date) !== '';
$filled_time = trim((string)$due_time) !== '';

if (($filled_date && !$filled_time) || (!$filled_date && $filled_time)) {
    set_flash('error', 'Untuk reminder, isi Due Date dan Time sekaligus.');
    if ($from === 'edit') redirect("../dashboard/edit.php?id=" . $id);
    redirect("../dashboard/index.php");
}

$due_at = null;
if ($filled_date && $filled_time) {
    $due_at = combine_due($due_date, $due_time);
    if ($due_at === null) {
        set_flash('error', 'Format tanggal/jam tidak valid. Gunakan YYYY-MM-DD atau DD/MM/YYYY.');
        if ($from === 'edit') redirect("../dashboard/edit.php?id=" . $id);
        redirect("../dashboard/index.php");
    }
}

$stmt = $pdo->prepare("
    UPDATE `$table`
    SET title = ?, notes = ?, due_at = ?, priority = ?, is_completed = ?, updated_at = NOW()
    WHERE id = ?
");
$stmt->execute([
    $title,
    $notes !== '' ? $notes : null,
    $due_at,
    $priority,
    $is_completed,
    $id
]);

edf_recalculate_priorities($table);


set_flash('success', 'Tugas diperbarui.');

if ($from === 'edit') {
    redirect("../dashboard/edit.php?id=" . $id);
}
redirect("../dashboard/index.php");
