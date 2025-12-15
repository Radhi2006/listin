<?php
require_once __DIR__ . "/../config/bootstrap.php";
require_login();

$user = current_user();
$table = user_table($user);

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare("DELETE FROM `$table` WHERE id = ?");
    $stmt->execute([$id]);
    edf_recalculate_priorities($table);

    set_flash('success', 'Tugas dihapus.');
}
redirect("../dashboard/index.php");

