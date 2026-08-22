<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$eventId = (int)($_GET['event_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) {
    flash('error', 'Event not found.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}
if (!canManageEvent($pdo, $eventId)) {
    flash('error', 'You do not have access to that event.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}

$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 40;
$offset = ($page - 1) * $perPage;

if ($q !== '') {
    $like = '%' . $q . '%';
    $countStmt = $pdo->prepare("SELECT COUNT(*) c FROM attendees WHERE event_id=? AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR unique_code LIKE ?)");
    $countStmt->execute([$eventId, $like, $like, $like, $like]);
    $total = (int)$countStmt->fetch()['c'];

    $stmt = $pdo->prepare("SELECT * FROM attendees WHERE event_id=? AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR unique_code LIKE ?) ORDER BY full_name ASC LIMIT $perPage OFFSET $offset");
    $stmt->execute([$eventId, $like, $like, $like, $like]);
} else {
    $countStmt = $pdo->prepare("SELECT COUNT(*) c FROM attendees WHERE event_id=?");
    $countStmt->execute([$eventId]);
    $total = (int)$countStmt->fetch()['c'];

    $stmt = $pdo->prepare("SELECT * FROM attendees WHERE event_id=? ORDER BY full_name ASC LIMIT $perPage OFFSET $offset");
    $stmt->execute([$eventId]);
}
$attendees = $stmt->fetchAll();
$totalPages = max(1, ceil($total / $perPage));

$pageTitle = 'Attendees';
$activeNav = 'events';
$showBack = true;
$backUrl = baseUrl('admin/event_edit.php?id=' . $eventId);
$topbarTitle = $event['name'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow"><?= e($event['name']) ?></span>
  <h1 class="page-title">Attendees</h1>
  <p class="page-sub"><?= $total ?> registered · each holds one unique QR pass.</p>
</div>

<?php if ($msg = flash('success')): ?><div class="toast success"><?= e($msg) ?></div><?php endif; ?>

<div class="btn-block-row" style="margin-bottom:10px;">
  <a class="btn btn-primary" href="<?= baseUrl('admin/attendee_add.php?event_id=' . $eventId) ?>"><?= icon('user-plus') ?> Add one</a>
  <a class="btn btn-outline" href="<?= baseUrl('admin/attendees_import.php?event_id=' . $eventId) ?>"><?= icon('upload') ?> Bulk import</a>
</div>
<a class="btn btn-ghost" href="<?= baseUrl('admin/qr_bulk.php?event_id=' . $eventId) ?>" style="margin-bottom:18px;"><?= icon('qr') ?> Download all QR passes</a>

<form method="GET" style="margin-bottom:14px;">
  <input type="hidden" name="event_id" value="<?= $eventId ?>">
  <input type="text" name="q" placeholder="Search name, email, phone or code…" value="<?= e($q) ?>">
</form>

<div class="card" style="padding:6px 12px;">
  <?php if (!$attendees): ?>
    <div class="empty-state">
      <?= icon('users') ?>
      <div class="t">No attendees found</div>
      <p><?= $q !== '' ? 'Try a different search.' : 'Add attendees one by one, or bulk import a spreadsheet.' ?></p>
    </div>
  <?php else: foreach ($attendees as $a): ?>
    <a class="list-row" href="<?= baseUrl('admin/qr_view.php?id=' . $a['id']) ?>">
      <div class="avatar"><?= e(strtoupper(substr($a['full_name'], 0, 1))) ?></div>
      <div class="main">
        <div class="title"><?= e($a['full_name']) ?></div>
        <div class="sub"><?= e($a['category']) ?><?= $a['phone'] ? ' · ' . e($a['phone']) : '' ?></div>
      </div>
      <div class="chev"><?= icon('chevron-right') ?></div>
    </a>
  <?php endforeach; endif; ?>
</div>

<?php if ($totalPages > 1): ?>
  <div class="btn-block-row" style="margin-top:14px;">
    <?php if ($page > 1): ?>
      <a class="btn btn-outline" href="?event_id=<?= $eventId ?>&q=<?= urlencode($q) ?>&page=<?= $page - 1 ?>">Previous</a>
    <?php endif; ?>
    <?php if ($page < $totalPages): ?>
      <a class="btn btn-outline" href="?event_id=<?= $eventId ?>&q=<?= urlencode($q) ?>&page=<?= $page + 1 ?>">Next</a>
    <?php endif; ?>
  </div>
  <p class="text-center text-dim" style="font-size:11.5px;margin-top:8px;">Page <?= $page ?> of <?= $totalPages ?></p>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
