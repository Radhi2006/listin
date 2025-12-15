<?php
require_once __DIR__ . "/../config/bootstrap.php";

if (is_logged_in()) {
    redirect("../dashboard/index.php");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !verify_password($password, (string)$user['password_plain'])) {
        set_flash('error', 'Username atau password salah.');
        redirect("login.php");
    }

    $_SESSION['user_id'] = (int)$user['id'];

    $table = user_table($user);
    create_todos_table($table);

    redirect("../dashboard/index.php");
}

$flash = get_flash();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ListIn - Login</title>
  <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>

<div class="auth-shell">
  <section class="brand-side">
    <div class="brand-box">
      <img class="brand-logo" src="../assets/img/logo.png" alt="ListIn Logo">
      <div class="brand-title">ListIn</div>
      <p class="brand-sub">Welcome To ListIn<br>Ruang digital untuk semua rencanamu.</p>
    </div>
  </section>

  <section class="form-side">
    <div class="form-card">
      <h2>Login</h2>

      <?php if ($flash): ?>
        <div class="flash <?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
      <?php endif; ?>

      <form method="post">
        <label class="label">Username</label>
        <input class="input" name="username" required>

        <label class="label">Password</label>
        <input class="input" type="password" name="password" required>

        <div class="row-between">
          <a class="link" href="#" onclick="return false;"></a>
        </div>

        <div class="btn-stack">
          <button class="btn" type="submit">Sign In</button>
          <a class="btn" href="register.php">Sign Up</a>
        </div>
      </form>
    </div>
  </section>
</div>

</body>
</html>
