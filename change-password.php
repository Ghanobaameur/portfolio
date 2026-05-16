<?php
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

require_once __DIR__ . '/../config.php';

// Already logged in
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$timeout = isset($_GET['timeout']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Simple rate limiting: max 5 attempts per 15 min
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = ['count' => 0, 'reset_at' => time() + 900];
    }
    if (time() > $_SESSION['login_attempts']['reset_at']) {
        $_SESSION['login_attempts'] = ['count' => 0, 'reset_at' => time() + 900];
    }
    if ($_SESSION['login_attempts']['count'] >= 5) {
        $error = 'Too many failed attempts. Please wait 15 minutes.';
    } elseif ($username === ADMIN_USER && password_verify($password, getAdminPassHash())) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['last_activity']   = time();
        unset($_SESSION['login_attempts']);
        header('Location: dashboard.php');
        exit;
    } else {
        $_SESSION['login_attempts']['count']++;
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — Portfolio</title>
  <?php include __DIR__ . '/admin_styles.php'; ?>
  <style>
    body { display: flex; align-items: center; justify-content: center; min-height: 100vh; background: var(--admin-bg); }
    .login-card {
      width: 100%; max-width: 420px;
      background: var(--admin-card);
      border: 1px solid var(--admin-border);
      border-radius: 12px;
      padding: 40px;
    }
    .login-logo {
      font-size: 2rem;
      font-weight: 700;
      color: var(--admin-accent);
      text-align: center;
      margin-bottom: 8px;
      font-family: Georgia, serif;
    }
    .login-sub {
      text-align: center;
      color: var(--admin-muted);
      font-size: .85rem;
      margin-bottom: 32px;
    }
  </style>
</head>
<body>
<div class="login-card">
  <div class="login-logo">G·B</div>
  <div class="login-sub">Admin Panel</div>

  <?php if ($timeout): ?>
  <div class="alert alert-warning">Session expired. Please log in again.</div>
  <?php endif; ?>

  <?php if ($error): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="login.php">
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="username">Username</label>
      <input type="text" id="username" name="username"
             value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
             required autocomplete="username" autofocus>
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password"
             required autocomplete="current-password">
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;margin-top:8px;">Sign In</button>
  </form>
</div>
</body>
</html>
