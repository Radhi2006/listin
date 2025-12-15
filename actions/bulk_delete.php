<?php
require_once __DIR__ . "/../config/bootstrap.php";
require_login();

$user = current_user();
$table = user_table($user);

$ids = $_POST['ids'] ?? [];
$ids = array_filter(array_map('intval', (array)$ids));

if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("DELETE FROM `$table` WHERE id IN ($in)");
    $stmt->execute($ids);
    edf_recalculate_priorities($table);

    set_flash('success', 'Tugas terpilih dihapus.');
}
redirect("../dashboard/index.php");
