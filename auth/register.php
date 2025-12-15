<?php
require_once __DIR__ . "/../config/bootstrap.php";

if (is_logged_in()) {
    redirect("../dashboard/index.php");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        set_flash('error', 'Username dan password wajib diisi.');
        redirect("register.php");
    }

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
        set_flash('error', 'Username 3-30 karakter: huruf/angka/._-');
        redirect("register.php");
    }

    try {
        // Store hashed in password_plain column (still compatible)
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (username, password_plain, db_table) VALUES (?, ?, ?)");
        $stmt->execute([$username, $hashed, 'TEMP']);

        $userId = (int)$pdo->lastInsertId();
        $table = "todos_u_" . $userId;

        create_todos_table($table);

        $stmt = $pdo->prepare("UPDATE users SET db_table = ? WHERE id = ?");
        $stmt->execute([$table, $userId]);

        set_flash('success', 'Akun berhasil dibuat. Silakan login.');
        redirect("login.php");
    } catch (Exception $e) {
        set_flash('error', 'Gagal daftar. Username mungkin sudah dipakai.');
        redirect("register.php");
    }
}

$flash = get_flash();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ListIn - Signup</title>
  <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>

<div class="auth-shell reverse">
  <section class="form-side">
    <div class="form-card">
      <h2>Signup</h2>

      <?php if ($flash): ?>
        <div class="flash <?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
      <?php endif; ?>

      <form method="post">
        <label class="label">Username</label>
        <input class="input" name="username" required>

        <label class="label">Password</label>
        <input class="input" type="password" name="password" required>

        <div class="btn-stack">
          <button class="btn" type="submit">Sign Up</button>
        </div>
      </form>
    </div>
  </section>

  <section class="brand-side">
    <div class="brand-box">
      <img class="brand-logo" src="../assets/img/logo.png" alt="ListIn Logo">
      <div class="brand-title">ListIn</div>
      <p class="brand-sub">Welcome To ListIn<br>Ruang digital untuk semua rencanamu.</p>
    </div>
  </section>
</div>

</body>
</html>
