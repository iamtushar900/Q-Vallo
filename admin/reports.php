<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$eventId = (int)($_GET['event_id'] ?? 0);

if (!$eventId) {
    if (isSuperAdmin()) {
        $events = $pdo->query("SELECT * FROM events ORDER BY start_date DESC")->fetchAll();
    } else {
        $listStmt = $pdo->prepare("SELECT * FROM events WHERE created_by = ? ORDER BY start_date DESC");
        $listStmt->execute([currentUserId()]);
        $events = $listStmt->fetchAll();
    }
    $pageTitle = 'Reports';
    $activeNav = 'reports';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <div class="page-head">
      <span class="eyebrow">Insights</span>
      <h1 class="page-title">Reports</h1>
      <p class="page-sub">Pick an event to see its attendance breakdown.</p>
    </div>
    <div class="card" style="padding:6px 12px;">
      <?php if (!$events): ?>
        <div class="empty-state"><?= icon('chart') ?><div class="t">No events yet</div></div>
      <?php else: foreach ($events as $ev): ?>
        <a class="list-row" href="?event_id=<?= $ev['id'] ?>">
          <div class="avatar"><?= icon('calendar') ?></div>
          <div class="main">
            <div class="title"><?= e($ev['name']) ?></div>
            <div class="sub"><?= formatDateRange($ev['start_date'], $ev['end_date']) ?></div>
          </div>
          <?= eventStatusBadge($ev['status']) ?>
        </a>
      <?php endforeach; endif; ?>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) { header('Location: ' . baseUrl('admin/reports.php')); exit; }
if (!canManageEvent($pdo, $eventId)) {
    flash('error', 'You do not have access to that event.');
    header('Location: ' . baseUrl('admin/reports.php'));
    exit;
}

$sessions = $pdo->prepare("SELECT * FROM event_sessions WHERE event_id = ? ORDER BY start_time ASC");
$sessions->execute([$eventId]);
$sessions = $sessions->fetchAll();

$date = $_GET['date'] ?? date('Y-m-d');
$sessionFilter = (int)($_GET['session_id'] ?? 0);

// summary counts per session for the selected date
$summary = [];
foreach ($sessions as $s) {
    $c = $pdo->prepare("SELECT COUNT(*) c FROM attendance WHERE session_id = ? AND attendance_date = ?");
    $c->execute([$s['id'], $date]);
    $summary[$s['id']] = (int)$c->fetch()['c'];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) c FROM attendees WHERE event_id=?");
$countStmt->execute([$eventId]);
$totalAttendees = (int)$countStmt->fetch()['c'];

// log table
$sql = "SELECT at.*, a.full_name, a.category, es.session_name, u.full_name AS scanned_by_name
        FROM attendance at
        INNER JOIN attendees a ON a.id = at.attendee_id
        INNER JOIN event_sessions es ON es.id = at.session_id
        LEFT JOIN users u ON u.id = at.scanned_by
        WHERE at.event_id = ? AND at.attendance_date = ?";
$params = [$eventId, $date];
if ($sessionFilter) {
    $sql .= " AND at.session_id = ?";
    $params[] = $sessionFilter;
}
$sql .= " ORDER BY at.scanned_at DESC LIMIT 300";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$log = $stmt->fetchAll();

$pageTitle = 'Reports';
$activeNav = 'reports';
$showBack = true;
$backUrl = baseUrl('admin/reports.php');
$topbarTitle = $event['name'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow"><?= e($event['name']) ?></span>
  <h1 class="page-title">Attendance report</h1>
  <p class="page-sub"><?= $totalAttendees ?> total registered attendees.</p>
</div>

<form method="GET" class="card" style="margin-bottom:16px;">
  <input type="hidden" name="event_id" value="<?= $eventId ?>">
  <div class="form-grid-2">
    <div class="field">
      <label>Date</label>
      <input type="date" name="date" value="<?= e($date) ?>" onchange="this.form.submit()">
    </div>
    <div class="field">
      <label>Session</label>
      <select name="session_id" onchange="this.form.submit()">
        <option value="0">All sessions</option>
        <?php foreach ($sessions as $s): ?>
          <option value="<?= $s['id'] ?>" <?= $sessionFilter === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['session_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
</form>

<div class="stat-grid">
  <?php foreach ($sessions as $s): ?>
    <div class="stat-card">
      <div class="stat-num"><?= $summary[$s['id']] ?></div>
      <div class="stat-label"><?= e($s['session_name']) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<a class="btn btn-outline" style="margin-bottom:18px;"
   href="<?= baseUrl('admin/attendance_export.php?event_id=' . $eventId . '&date=' . urlencode($date) . '&session_id=' . $sessionFilter) ?>">
  <?= icon('download') ?> Export this view as CSV
</a>

<div class="section-title">Scan log — <?= formatDate($date) ?></div>
<div class="table-wrap">
  <table class="report">
    <tr><th>Attendee</th><th>Category</th><th>Session</th><th>Time</th><th>Scanned by</th></tr>
    <?php if (!$log): ?>
      <tr><td colspan="5" class="text-dim text-center" style="padding:24px 0;">No check-ins recorded for this filter.</td></tr>
    <?php else: foreach ($log as $row): ?>
      <tr>
        <td><?= e($row['full_name']) ?></td>
        <td><?= e($row['category']) ?></td>
        <td><?= e($row['session_name']) ?></td>
        <td><?= date('h:i A', strtotime($row['scanned_at'])) ?></td>
        <td><?= e($row['scanned_by_name'] ?? '—') ?></td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
