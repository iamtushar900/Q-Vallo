<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireSuperAdmin();

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role IN ('admin','super_admin')");
$stmt->execute([$id]);
$admin = $stmt->fetch();
if (!$admin) {
    flash('error', 'Admin not found.');
    header('Location: ' . baseUrl('admin/admins.php'));
    exit;
}
$isSelf     = ((int)$id === (int)currentUserId());
$isTheSuper = ($admin['role'] === 'super_admin');

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'reset_password') {
        $newPass = $_POST['new_password'] ?? '';
        if (strlen($newPass) < 8) {
            $error = 'New password must be at least 8 characters.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $id]);
            flash('success', 'Password updated.');
            header('Location: ' . baseUrl('admin/admin_edit.php?id=' . $id));
            exit;
        }
    } elseif ($action === 'toggle_status') {
        if ($isSelf) {
            $error = 'You cannot disable your own account here.';
        } elseif ($isTheSuper) {
            $error = 'The super-admin account cannot be disabled.';
        } else {
            $newStatus = $admin['status'] === 'active' ? 'inactive' : 'active';
            $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
            flash('success', $newStatus === 'active'
                ? 'Admin re-enabled.'
                : 'Admin disabled — they can no longer log in.');
            header('Location: ' . baseUrl('admin/admin_edit.php?id=' . $id));
            exit;
        }
    } elseif ($action === 'delete_admin') {
        if ($isSelf) {
            $error = 'You cannot delete your own account.';
        } elseif ($isTheSuper) {
            $error = 'The super-admin account cannot be deleted.';
        } else {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            flash('success', 'Admin removed. Their events are still in the system and now owned by no one — they will only show up for super-admin.');
            header('Location: ' . baseUrl('admin/admins.php'));
            exit;
        }
    }
}

// Their created events, so the super-admin can see what they own at a glance.
$eventsStmt = $pdo->prepare(
    "SELECT e.*, (SELECT COUNT(*) FROM attendees a WHERE a.event_id = e.id) AS attendee_count
       FROM events e
      WHERE e.created_by = ?
      ORDER BY e.start_date DESC"
);
$eventsStmt->execute([$id]);
$events = $eventsStmt->fetchAll();

$pageTitle = $admin['full_name'];
$activeNav = 'more';
$showBack = true;
$backUrl = baseUrl('admin/admins.php');
$topbarTitle = 'Admin settings';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">@<?= e($admin['username']) ?></span>
  <div class="flex-between">
    <h1 class="page-title" style="font-size:19px;">
      <?= e($admin['full_name']) ?>
      <?php if ($isTheSuper): ?>
        <span class="badge badge-neutral" style="margin-left:6px;">Super admin</span>
      <?php endif; ?>
    </h1>
    <span class="badge <?= $admin['status'] === 'active' ? 'badge-valid' : 'badge-duplicate' ?>">
      <?= $admin['status'] === 'active' ? 'Active' : 'Disabled' ?>
    </span>
  </div>
</div>

<?php if ($msg = flash('success')): ?><div class="toast success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="auth-error"><?= e($error) ?></div><?php endif; ?>

<div class="section-title">Events created by this admin</div>
<div class="card" style="padding:6px 12px;margin-bottom:16px;">
  <?php if (!$events): ?>
    <div class="empty-state">
      <?= icon('calendar') ?>
      <div class="t">No events yet</div>
      <p>This admin hasn't created any events.</p>
    </div>
  <?php else: foreach ($events as $ev): ?>
    <a class="list-row" href="<?= baseUrl('admin/event_edit.php?id=' . $ev['id']) ?>">
      <div class="avatar"><?= icon('calendar') ?></div>
      <div class="main">
        <div class="title"><?= e($ev['name']) ?></div>
        <div class="sub"><?= formatDateRange($ev['start_date'], $ev['end_date']) ?> · <?= (int)$ev['attendee_count'] ?> attendees</div>
      </div>
      <?= eventStatusBadge($ev['status']) ?>
    </a>
  <?php endforeach; endif; ?>
</div>

<div class="section-title">Account</div>
<div class="card">
  <form method="POST" style="margin-bottom:16px;">
    <?= csrfField() ?>
    <div class="field">
      <label>Set a new password</label>
      <input type="password" name="new_password" placeholder="At least 8 characters">
    </div>
    <input type="hidden" name="action" value="reset_password">
    <button class="btn btn-outline" type="submit">Update password</button>
  </form>

  <?php if (!$isTheSuper && !$isSelf): ?>
  <form method="POST" style="margin-bottom:10px;">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="toggle_status">
    <button class="btn <?= $admin['status'] === 'active' ? 'btn-danger' : 'btn-valid' ?>" type="submit">
      <?= $admin['status'] === 'active' ? icon('ban') . ' Disable login' : icon('check-circle') . ' Re-enable login' ?>
    </button>
  </form>

  <form method="POST">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="delete_admin">
    <button class="btn btn-ghost" type="submit" data-confirm="Permanently delete this admin? Their events stay in the database but will only be visible to the super-admin.">
      <?= icon('trash') ?> Delete admin
    </button>
  </form>
  <?php else: ?>
    <p class="text-dim" style="font-size:12.5px;">
      <?= $isSelf ? 'This is your own account. Use "More → Change your password" to change your password.' : 'The super-admin account cannot be disabled or deleted from this screen.' ?>
    </p>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
