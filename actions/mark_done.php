<?php
require_once __DIR__ . "/../config/bootstrap.php";
require_login();

$user = current_user();
$table = user_table($user);

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare("UPDATE `$table` SET is_completed = 1, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    edf_recalculate_priorities($table);

    set_flash('success', 'Tugas ditandai selesai dari reminder.');
}
redirect("../dashboard/index.php");
