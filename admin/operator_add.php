<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$error = null;
$vals = ['full_name' => '', 'username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid()) {
    $vals['full_name'] = trim($_POST['full_name'] ?? '');
    $vals['username']  = trim($_POST['username'] ?? '');
    $vals['email']     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';

    if ($vals['full_name'] === '' || $vals['username'] === '' || $password === '') {
        $error = 'Full name, username and password are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.\-]+$/', $vals['username'])) {
        $error = 'Username can only contain letters, numbers, dots, dashes and underscores.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$vals['username']]);
        if ($stmt->fetch()) {
            $error = 'That username is already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, password, full_name, email, role, status, created_by) VALUES (?,?,?,?, 'operator', 'active', ?)"
            );
            $stmt->execute([$vals['username'], $hash, $vals['full_name'], $vals['email'], currentUserId()]);
            $newId = $pdo->lastInsertId();
            flash('success', 'Operator credential created. Now assign them to an event.');
            header('Location: ' . baseUrl('admin/operator_assign.php?id=' . $newId));
            exit;
        }
    }
}

$pageTitle = 'New Operator';
$activeNav = 'more';
$showBack = true;
$backUrl = baseUrl('admin/operators.php');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">Access</span>
  <h1 class="page-title">Create operator credential</h1>
  <p class="page-sub">Give this login and password to the person scanning at the door.</p>
</div>

<?php if ($error): ?><div class="auth-error"><?= e($error) ?></div><?php endif; ?>

<form method="POST" class="card">
  <?= csrfField() ?>
  <div class="field">
    <label>Full name</label>
    <input type="text" name="full_name" placeholder="e.g. Gate Desk 1" value="<?= e($vals['full_name']) ?>" required>
  </div>
  <div class="field">
    <label>Username</label>
    <input type="text" name="username" placeholder="e.g. gate.desk1" value="<?= e($vals['username']) ?>" required>
  </div>
  <div class="field">
    <label>Email (optional)</label>
    <input type="email" name="email" value="<?= e($vals['email']) ?>">
  </div>
  <div class="field">
    <label>Password</label>
    <input type="password" name="password" placeholder="At least 6 characters" required>
  </div>
  <button class="btn btn-primary" type="submit">Create credential</button>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
