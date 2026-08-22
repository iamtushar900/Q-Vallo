<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireSuperAdmin();

$pdo = getDB();

$admins = $pdo->query(
    "SELECT u.*,
        (SELECT COUNT(*) FROM events e WHERE e.created_by = u.id) AS event_count,
        (SELECT COUNT(*) FROM users op WHERE op.role = 'operator' AND op.created_by = u.id) AS operator_count
     FROM users u
     WHERE u.role IN ('admin','super_admin')
     ORDER BY (u.role = 'super_admin') DESC, u.created_at ASC"
)->fetchAll();

$pageTitle = 'Admins';
$activeNav = 'more';
$showBack = true;
$backUrl = baseUrl('admin/more.php');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">Super admin</span>
  <h1 class="page-title">Admin accounts</h1>
  <p class="page-sub">Create, disable, or remove admin logins. Each admin only sees the events they create.</p>
</div>

<?php if ($msg = flash('success')): ?><div class="toast success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($msg = flash('error')): ?><div class="auth-error"><?= e($msg) ?></div><?php endif; ?>

<a class="btn btn-primary" href="<?= baseUrl('admin/admin_add.php') ?>" style="margin-bottom:16px;">
  <?= icon('user-plus') ?> Add new admin
</a>

<div class="card" style="padding:6px 12px;">
  <?php foreach ($admins as $a): ?>
    <a class="list-row" href="<?= baseUrl('admin/admin_edit.php?id=' . $a['id']) ?>">
      <div class="avatar"><?= e(strtoupper(substr($a['full_name'], 0, 1))) ?></div>
      <div class="main">
        <div class="title">
          <?= e($a['full_name']) ?>
          <?php if ($a['role'] === 'super_admin'): ?>
            <span class="badge badge-neutral" style="margin-left:6px;">Super admin</span>
          <?php endif; ?>
        </div>
        <div class="sub">
          @<?= e($a['username']) ?> ·
          <?= (int)$a['event_count'] ?> event(s) ·
          <?= (int)$a['operator_count'] ?> operator(s)
        </div>
      </div>
      <span class="badge <?= $a['status'] === 'active' ? 'badge-valid' : 'badge-duplicate' ?>">
        <?= $a['status'] === 'active' ? 'Active' : 'Disabled' ?>
      </span>
    </a>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
