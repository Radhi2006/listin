<?php
require_once __DIR__ . "/../config/bootstrap.php";
require_login();

$user = current_user();
$table = user_table($user);

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare("UPDATE `$table` SET is_completed = 1 - is_completed, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    edf_recalculate_priorities($table);
}
redirect("../dashboard/index.php");
