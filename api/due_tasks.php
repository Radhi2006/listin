<?php
require_once __DIR__ . "/../config/bootstrap.php";

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['user_id' => null, 'tasks' => []]);
    exit;
}

$user = current_user();
$table = user_table($user);
create_todos_table($table);

/**
 * IMPORTANT:
 * Jangan pakai NOW() di sini.
 * Kita kirim semua task pending yang punya due_at,
 * biar JS yang bandingin pakai waktu browser.
 */
$stmt = $pdo->prepare("
    SELECT id, title, due_at
    FROM `$table`
    WHERE is_completed = 0
      AND due_at IS NOT NULL
    ORDER BY due_at ASC
    LIMIT 50
");
$stmt->execute();

$tasks = $stmt->fetchAll();

echo json_encode([
    'user_id' => (int)$user['id'],
    'tasks' => $tasks
]);
