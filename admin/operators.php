<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();

if (isSuperAdmin()) {
    $operators = $pdo->query(
        "SELECT u.*,
            (SELECT COUNT(*) FROM operator_assignments oa WHERE oa.operator_id = u.id) AS event_count
         FROM users u WHERE u.role = 'operator' ORDER BY u.created_at DESC"
    )->fetchAll();
} else {
    $stmt = $pdo->prepare(
        "SELECT u.*,
            (SELECT COUNT(*) FROM operator_assignments oa WHERE oa.operator_id = u.id) AS event_count
         FROM users u
         WHERE u.role = 'operator' AND u.created_by = ?
         ORDER BY u.created_at DESC"
    );
    $stmt->execute([currentUserId()]);
    $operators = $stmt->fetchAll();
}

$pageTitle = 'Operators';
$activeNav = 'more';
$showBack = true;
$backUrl = baseUrl('admin/more.php');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">Access</span>
  <h1 class="page-title">Scan operators</h1>
  <p class="page-sub">Create login credentials for gate/counter staff and assign them to events.</p>
</div>

<?php if ($msg = flash('success')): ?><div class="toast success"><?= e($msg) ?></div><?php endif; ?>

<a class="btn btn-primary" href="<?= baseUrl('admin/operator_add.php') ?>" style="margin-bottom:16px;">
  <?= icon('user-plus') ?> Create operator credential
</a>

<div class="card" style="padding:6px 12px;">
  <?php if (!$operators): ?>
    <div class="empty-state">
      <?= icon('shield') ?>
      <div class="t">No operators yet</div>
      <p>Create a login for anyone who will scan passes at the door.</p>
    </div>
  <?php else: foreach ($operators as $op): ?>
    <a class="list-row" href="<?= baseUrl('admin/operator_assign.php?id=' . $op['id']) ?>">
      <div class="avatar"><?= e(strtoupper(substr($op['full_name'], 0, 1))) ?></div>
      <div class="main">
        <div class="title"><?= e($op['full_name']) ?></div>
        <div class="sub">@<?= e($op['username']) ?> · <?= (int)$op['event_count'] ?> event(s) assigned</div>
      </div>
      <span class="badge <?= $op['status'] === 'active' ? 'badge-valid' : 'badge-duplicate' ?>"><?= $op['status'] === 'active' ? 'Active' : 'Disabled' ?></span>
    </a>
  <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
