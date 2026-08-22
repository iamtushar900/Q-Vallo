<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$filter = $_GET['status'] ?? 'all';
$allowed = ['all', 'active', 'cancelled', 'completed'];
if (!in_array($filter, $allowed, true)) $filter = 'all';

$scopeSql = isSuperAdmin() ? '' : ' AND e.created_by = :uid ';

$sql = "SELECT e.*, (SELECT COUNT(*) FROM attendees a WHERE a.event_id=e.id) attendee_count
        FROM events e
        WHERE 1=1 $scopeSql"
     . ($filter !== 'all' ? " AND e.status = :status " : '')
     . " ORDER BY e.start_date DESC";

$stmt = $pdo->prepare($sql);
if (!isSuperAdmin()) $stmt->bindValue(':uid', currentUserId(), PDO::PARAM_INT);
if ($filter !== 'all') $stmt->bindValue(':status', $filter);
$stmt->execute();
$events = $stmt->fetchAll();

$pageTitle = 'Events';
$activeNav = 'events';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">Manage</span>
  <h1 class="page-title">Events</h1>
  <p class="page-sub">
    <?= isSuperAdmin()
        ? 'Every event on the platform — filter, edit, cancel.'
        : 'Your events. Create, edit, or cancel and their meal sessions.' ?>
  </p>
</div>

<a href="<?= baseUrl('admin/event_add.php') ?>" class="btn btn-primary" style="margin-bottom:16px;">
  <?= icon('plus') ?> Create new event
</a>

<div class="pill-row">
  <a href="?status=all" class="pill <?= $filter === 'all' ? 'active' : '' ?>">All</a>
  <a href="?status=active" class="pill <?= $filter === 'active' ? 'active' : '' ?>">Active</a>
  <a href="?status=cancelled" class="pill <?= $filter === 'cancelled' ? 'active' : '' ?>">Cancelled</a>
  <a href="?status=completed" class="pill <?= $filter === 'completed' ? 'active' : '' ?>">Completed</a>
</div>

<div class="card" style="padding:6px 12px;">
  <?php if (!$events): ?>
    <div class="empty-state">
      <?= icon('calendar') ?>
      <div class="t">No events here</div>
      <p>Try a different filter, or create a new event.</p>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
