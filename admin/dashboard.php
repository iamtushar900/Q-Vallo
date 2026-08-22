<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();

// Super-admin sees the whole platform; regular admins only see their own work.
if (isSuperAdmin()) {
    $totalEvents    = (int)$pdo->query("SELECT COUNT(*) c FROM events")->fetch()['c'];
    $activeEvents   = (int)$pdo->query("SELECT COUNT(*) c FROM events WHERE status='active'")->fetch()['c'];
    $totalAttendees = (int)$pdo->query("SELECT COUNT(*) c FROM attendees")->fetch()['c'];
    $todayCheckins  = (int)$pdo->query("SELECT COUNT(*) c FROM attendance WHERE attendance_date = CURRENT_DATE")->fetch()['c'];

    $recentEvents = $pdo->query(
        "SELECT e.*, (SELECT COUNT(*) FROM attendees a WHERE a.event_id = e.id) AS attendee_count
         FROM events e ORDER BY e.created_at DESC LIMIT 5"
    )->fetchAll();
} else {
    $uid = currentUserId();

    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM events WHERE created_by = ?");
    $stmt->execute([$uid]);
    $totalEvents = (int)$stmt->fetch()['c'];

    $stmt = $pdo->prepare("SELECT COUNT(*) c FROM events WHERE status='active' AND created_by = ?");
    $stmt->execute([$uid]);
    $activeEvents = (int)$stmt->fetch()['c'];

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) c FROM attendees a
           INNER JOIN events e ON e.id = a.event_id
          WHERE e.created_by = ?"
    );
    $stmt->execute([$uid]);
    $totalAttendees = (int)$stmt->fetch()['c'];

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) c FROM attendance at
           INNER JOIN events e ON e.id = at.event_id
          WHERE at.attendance_date = CURRENT_DATE AND e.created_by = ?"
    );
    $stmt->execute([$uid]);
    $todayCheckins = (int)$stmt->fetch()['c'];

    $stmt = $pdo->prepare(
        "SELECT e.*, (SELECT COUNT(*) FROM attendees a WHERE a.event_id = e.id) AS attendee_count
           FROM events e
          WHERE e.created_by = ?
          ORDER BY e.created_at DESC LIMIT 5"
    );
    $stmt->execute([$uid]);
    $recentEvents = $stmt->fetchAll();
}

$pageTitle = 'Dashboard';
$activeNav = 'home';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow"><?= isSuperAdmin() ? 'Platform overview' : 'Overview' ?></span>
  <h1 class="page-title">Good to see you, <?= e(explode(' ', currentUserName())[0]) ?></h1>
  <p class="page-sub">
    <?= isSuperAdmin()
        ? "Here's what's happening across every admin's events today."
        : "Here's what's happening across your events today." ?>
  </p>
</div>

<div class="stat-grid">
  <div class="stat-card accent">
    <div class="stat-num"><?= $todayCheckins ?></div>
    <div class="stat-label">Check-ins today</div>
  </div>
  <div class="stat-card">
    <div class="stat-num"><?= $activeEvents ?></div>
    <div class="stat-label">Active events</div>
  </div>
  <div class="stat-card">
    <div class="stat-num"><?= $totalAttendees ?></div>
    <div class="stat-label">Total attendees</div>
  </div>
  <div class="stat-card">
    <div class="stat-num"><?= $totalEvents ?></div>
    <div class="stat-label">All-time events</div>
  </div>
</div>

<a href="<?= baseUrl('admin/event_add.php') ?>" class="btn btn-primary" style="margin-bottom:8px;">
  <?= icon('plus') ?> Create new event
</a>

<div class="section-title">Recent events</div>
<div class="card" style="padding:6px 12px;">
  <?php if (!$recentEvents): ?>
    <div class="empty-state">
      <?= icon('calendar') ?>
      <div class="t">No events yet</div>
      <p>Create your first event to start generating passes.</p>
    </div>
  <?php else: foreach ($recentEvents as $ev): ?>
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
