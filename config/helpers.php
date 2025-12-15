<?php
declare(strict_types=1);

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header("Location: {$url}");
    exit;
}

function set_flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array {
    if (!isset($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function verify_password(string $input, string $stored): bool {
    if (password_verify($input, $stored)) return true;
    return hash_equals($stored, $input);
}

function current_user(): ?array {
    global $pdo;
    if (!is_logged_in()) return null;

    static $cached = null;
    if ($cached !== null) return $cached;

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $u = $stmt->fetch();
    $cached = $u ?: null;
    return $cached;
}

function require_login(): void {
    if (!is_logged_in()) {
        redirect("../auth/login.php");
    }
}

function user_table(array $user): string {
    $t = $user['db_table'] ?? '';
    if (!preg_match('/^todos_u_\d+$/', $t)) {
        $id = (int)($user['id'] ?? 0);
        $t = "todos_u_" . $id;
    }
    return $t;
}

function create_todos_table(string $table): void {
    global $pdo;

    if (!preg_match('/^todos_u_\d+$/', $table)) return;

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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
}

/**
 * Normalize date string into Y-m-d.
 * Accept:
 * - YYYY-MM-DD
 * - DD/MM/YYYY
 * - DD-MM-YYYY
 */
function normalize_date(?string $date): ?string {
    $date = trim((string)$date);
    if ($date === '') return null;

    // YYYY-MM-DD
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return $date;
    }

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

/**
 * Normalize time into HH:MM
 * Accept:
 * - HH:MM
 * - HH.MM
 */
function normalize_time(?string $time): ?string {
    $time = trim((string)$time);
    if ($time === '') return null;

    if (preg_match('/^\d{2}:\d{2}$/', $time)) {
        return $time;
    }

    if (preg_match('/^\d{2}\.\d{2}$/', $time)) {
        return str_replace('.', ':', $time);
    }

    return null;
}

/**
 * Combine due date + time into "Y-m-d H:i:s"
 * Return null if incomplete or invalid.
 */
function combine_due(?string $date, ?string $time): ?string {
    $d = normalize_date($date);
    $t = normalize_time($time);

    if (!$d || !$t) return null;

    $dt = DateTime::createFromFormat('Y-m-d H:i', "{$d} {$t}");
    if (!$dt) return null;

    return $dt->format('Y-m-d H:i:s');
}

function edf_recalculate_priorities(string $table, int $highCount = 1, int $mediumCount = 2): void {
    global $pdo;

    if (!preg_match('/^todos_u_\d+$/', $table)) return;

    // Pastikan tabel ada + schema benar
    create_todos_table($table);

    // Ambil semua task pending yang punya due_at
    $stmt = $pdo->prepare("
        SELECT id
        FROM `$table`
        WHERE is_completed = 0
          AND due_at IS NOT NULL
        ORDER BY due_at ASC
    ");
    $stmt->execute();
    $ids = array_column($stmt->fetchAll(), 'id');

    if (!$ids) return;

    // Reset semua task due_at jadi Low dulu
    $pdo->exec("UPDATE `$table` SET priority='Low' WHERE is_completed=0 AND due_at IS NOT NULL");

    // Assign EDF: paling dekat jadi High, berikutnya Medium
    $highIds = array_slice($ids, 0, $highCount);
    $mediumIds = array_slice($ids, $highCount, $mediumCount);

    if ($highIds) {
        $in = implode(',', array_fill(0, count($highIds), '?'));
        $stmt = $pdo->prepare("UPDATE `$table` SET priority='High' WHERE id IN ($in)");
        $stmt->execute($highIds);
    }

    if ($mediumIds) {
        $in = implode(',', array_fill(0, count($mediumIds), '?'));
        $stmt = $pdo->prepare("UPDATE `$table` SET priority='Medium' WHERE id IN ($in)");
        $stmt->execute($mediumIds);
    }
}

