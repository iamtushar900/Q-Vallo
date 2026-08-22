<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$error = null;
$done  = false;
$pdo   = null;

try {
    $pdo = getDB();
} catch (Throwable $e) {
    $error = 'Could not connect to the database. Check config/database.php first.';
}

$adminExists = false;
if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) c FROM users WHERE role IN ('super_admin','admin')");
        $adminExists = ((int)$stmt->fetch()['c']) > 0;
    } catch (Throwable $e) {
        $error = 'The database tables were not found. Import database/schema.sql first, then reload this page.';
    }
}

if ($pdo && !$adminExists && !$error && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($username === '' || $fullName === '' || $password === '') {
        $error = 'Please fill in every field.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role, status) VALUES (?,?,?, 'super_admin','active')");
        try {
            $stmt->execute([$username, $hash, $fullName]);
            $done = true;
        } catch (PDOException $e) {
            $error = 'That username is already taken.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title>Setup · <?= e(APP_NAME) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-logo">
    <div class="brand-mark">G</div>
    <div><div class="name"><?= e(APP_NAME) ?></div><div class="tag"><?= e(APP_TAGLINE) ?></div></div>
  </div>

  <?php if ($error): ?>
    <div class="auth-title">Setup</div>
    <div class="auth-error"><?= e($error) ?></div>
    <p class="text-dim" style="font-size:13px;line-height:1.6">
      1. Create a database and import <b>database/schema.sql</b>.<br>
      2. Edit <b>config/database.php</b> with your DB credentials.<br>
      3. Reload this page.
    </p>

  <?php elseif ($adminExists && !$done): ?>
    <div class="auth-title">Already set up</div>
    <p class="auth-sub">An admin account already exists for this installation.</p>
    <a class="btn btn-primary" href="login.php">Go to login</a>

  <?php elseif ($done): ?>
    <div class="result-icon" style="background:var(--valid-bg);color:var(--valid);margin:0 auto 16px;"><?php require_once 'includes/icons.php'; echo icon('check-circle'); ?></div>
    <div class="auth-title text-center">Admin account created</div>
    <p class="auth-sub text-center">You can now sign in with the credentials you just set.</p>
    <a class="btn btn-primary" href="login.php">Go to login</a>

  <?php else: ?>
    <div class="auth-title">Create the super-admin account</div>
    <p class="auth-sub">This is a one-time step. The super-admin can create and manage every other admin account after this.</p>
    <form method="POST" autocomplete="off">
      <div class="field">
        <label>Full name</label>
        <input type="text" name="full_name" placeholder="e.g. Riya Sharma" required>
      </div>
      <div class="field">
        <label>Username</label>
        <input type="text" name="username" placeholder="admin" required>
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" placeholder="At least 8 characters" required>
      </div>
      <div class="field">
        <label>Confirm password</label>
        <input type="password" name="confirm" placeholder="Repeat password" required>
      </div>
      <button class="btn btn-primary" type="submit">Create admin account</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
