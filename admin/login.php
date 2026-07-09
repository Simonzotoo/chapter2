<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';

    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        $error = 'Your session expired. Please try again.';
    } elseif (hash_equals(ADMIN_USERNAME, (string)$user) && password_verify((string)$pass, ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        header('Location: index.php');
        exit;
    } else {
        sleep(1);
        $error = 'Incorrect username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin login — Chapter 2 Fashion Galore</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../style.css">
<style>
body{min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--cream)}
.login-box{background:#fff;padding:40px;width:340px;max-width:90vw;box-shadow:0 10px 40px rgba(0,0,0,.08)}
.login-box h1{font-family:'Playfair Display',serif;font-size:22px;margin-bottom:24px;text-align:center}
.login-box label{display:block;font-size:13px;letter-spacing:1px;text-transform:uppercase;margin-bottom:6px;color:var(--espresso)}
.login-box input{width:100%;padding:12px;border:1px solid var(--cream2);font-family:'Jost',sans-serif;font-size:15px;margin-bottom:18px}
.login-box button{width:100%;padding:14px;background:var(--espresso);color:#fff;border:none;font-family:'Jost',sans-serif;letter-spacing:1px;text-transform:uppercase;font-size:13px;cursor:pointer}
.login-box .err{background:#fde8e8;color:#a33;padding:10px 14px;font-size:14px;margin-bottom:18px}
</style>
</head>
<body>
<div class="login-box">
  <h1>CHAPTER 2 — Admin</h1>
  <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" autocomplete="username" required>
    <label for="password">Password</label>
    <input type="password" id="password" name="password" autocomplete="current-password" required>
    <button type="submit">Log in</button>
  </form>
</div>
</body>
</html>
