<?php
require_once __DIR__ . "/../config/bootstrap.php";
require_login();

$user = current_user();
$table = user_table($user);
create_todos_table($table);

$title = trim($_POST['title'] ?? '');
$due_date = $_POST['due_date'] ?? '';
$due_time = $_POST['due_time'] ?? '';

if ($title === '') {
    set_flash('error', 'Judul tugas tidak boleh kosong.');
    redirect("../dashboard/index.php");
}

// Jika user isi salah satu saja, paksa lengkap
$filled_date = trim((string)$due_date) !== '';
$filled_time = trim((string)$due_time) !== '';

if (($filled_date && !$filled_time) || (!$filled_date && $filled_time)) {
    set_flash('error', 'Untuk reminder, isi Due Date dan Time sekaligus.');
    redirect("../dashboard/index.php");
}

$due_at = null;
if ($filled_date && $filled_time) {
    $due_at = combine_due($due_date, $due_time);
    if ($due_at === null) {
        set_flash('error', 'Format tanggal/jam tidak valid. Gunakan YYYY-MM-DD atau DD/MM/YYYY.');
        redirect("../dashboard/index.php");
    }
}

$stmt = $pdo->prepare("INSERT INTO `$table` (title, due_at) VALUES (?, ?)");
$stmt->execute([$title, $due_at]);

edf_recalculate_priorities($table);

set_flash('success', 'Tugas ditambahkan.');
redirect("../dashboard/index.php");
