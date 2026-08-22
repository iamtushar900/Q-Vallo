<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid() && ($_POST['action'] ?? '') === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([currentUserId()]);
    $me = $stmt->fetch();

    if (!password_verify($current, $me['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, currentUserId()]);
        flash('success', 'Password updated.');
        header('Location: ' . baseUrl('admin/more.php'));
        exit;
    }
}

$pageTitle = 'More';
$activeNav = 'more';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">Account</span>
  <h1 class="page-title">More</h1>
  <p class="page-sub">Signed in as <?= e(currentUserName()) ?> · <?= isSuperAdmin() ? 'Super admin' : 'Admin' ?>.</p>
</div>

<?php if ($msg = flash('success')): ?><div class="toast success"><?= e($msg) ?></div><?php endif; ?>

<div class="card" style="padding:6px 12px;margin-bottom:16px;">
  <?php if (isSuperAdmin()): ?>
  <a class="list-row" href="<?= baseUrl('admin/admins.php') ?>">
    <div class="avatar"><?= icon('shield') ?></div>
    <div class="main"><div class="title">Admins</div><div class="sub">Create, disable or remove admin accounts</div></div>
    <div class="chev"><?= icon('chevron-right') ?></div>
  </a>
  <a class="list-row" href="<?= baseUrl('admin/stats.php') ?>">
    <div class="avatar"><?= icon('chart') ?></div>
    <div class="main"><div class="title">Traffic stats</div><div class="sub">Daily &amp; total login-page opens · pie by country</div></div>
    <div class="chev"><?= icon('chevron-right') ?></div>
  </a>
  <?php endif; ?>
  <a class="list-row" href="<?= baseUrl('admin/operators.php') ?>">
    <div class="avatar"><?= icon('shield') ?></div>
    <div class="main"><div class="title">Scan operators</div><div class="sub">Create logins & assign events</div></div>
    <div class="chev"><?= icon('chevron-right') ?></div>
  </a>
  <a class="list-row" href="<?= baseUrl('admin/events.php') ?>">
    <div class="avatar"><?= icon('calendar') ?></div>
    <div class="main"><div class="title">All events</div><div class="sub">Create, edit, cancel</div></div>
    <div class="chev"><?= icon('chevron-right') ?></div>
  </a>
  <a class="list-row" href="<?= baseUrl('admin/reports.php') ?>">
    <div class="avatar"><?= icon('chart') ?></div>
    <div class="main"><div class="title">Reports</div><div class="sub">Attendance & exports</div></div>
    <div class="chev"><?= icon('chevron-right') ?></div>
  </a>
</div>

<div class="section-title">Change your password</div>
<?php if ($error): ?><div class="auth-error"><?= e($error) ?></div><?php endif; ?>
<form method="POST" class="card" style="margin-bottom:16px;">
  <?= csrfField() ?>
  <input type="hidden" name="action" value="change_password">
  <div class="field">
    <label>Current password</label>
    <input type="password" name="current_password" required>
  </div>
  <div class="field">
    <label>New password</label>
    <input type="password" name="new_password" placeholder="At least 8 characters" required>
  </div>
  <div class="field">
    <label>Confirm new password</label>
    <input type="password" name="confirm_password" required>
  </div>
  <button class="btn btn-primary" type="submit">Update password</button>
</form>

<a class="btn btn-outline" href="<?= baseUrl('logout.php') ?>"><?= icon('logout') ?> Log out</a>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
