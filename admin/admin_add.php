<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireSuperAdmin();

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
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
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
                "INSERT INTO users (username, password, full_name, email, role, status, created_by)
                 VALUES (?,?,?,?, 'admin', 'active', ?)"
            );
            $stmt->execute([$vals['username'], $hash, $vals['full_name'], $vals['email'], currentUserId()]);
            flash('success', 'Admin account created.');
            header('Location: ' . baseUrl('admin/admins.php'));
            exit;
        }
    }
}

$pageTitle = 'New Admin';
$activeNav = 'more';
$showBack = true;
$backUrl = baseUrl('admin/admins.php');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">Super admin</span>
  <h1 class="page-title">Create an admin</h1>
  <p class="page-sub">This admin will only see the events they themselves create.</p>
</div>

<?php if ($error): ?><div class="auth-error"><?= e($error) ?></div><?php endif; ?>

<form method="POST" class="card">
  <?= csrfField() ?>
  <div class="field">
    <label>Full name</label>
    <input type="text" name="full_name" placeholder="e.g. Priya Verma" value="<?= e($vals['full_name']) ?>" required>
  </div>
  <div class="field">
    <label>Username</label>
    <input type="text" name="username" placeholder="e.g. priya.v" value="<?= e($vals['username']) ?>" required>
  </div>
  <div class="field">
    <label>Email (optional)</label>
    <input type="email" name="email" value="<?= e($vals['email']) ?>">
  </div>
  <div class="field">
    <label>Password</label>
    <input type="password" name="password" placeholder="At least 8 characters" required>
  </div>
  <button class="btn btn-primary" type="submit">Create admin account</button>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
