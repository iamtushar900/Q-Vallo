<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$id]);
$event = $stmt->fetch();
if (!$event) {
    flash('error', 'Event not found.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}
if (!canManageEvent($pdo, $id)) {
    flash('error', 'You do not have access to that event.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_details') {
        $name = trim($_POST['name'] ?? '');
        $venue = trim($_POST['venue'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $start = $_POST['start_date'] ?? '';
        $end = $_POST['end_date'] ?? '';

        if ($name === '' || !$start || !$end) {
            $error = 'Name, start date and end date are required.';
        } elseif ($end < $start) {
            $error = 'End date cannot be before the start date.';
        } else {
            $stmt = $pdo->prepare("UPDATE events SET name=?, venue=?, description=?, start_date=?, end_date=? WHERE id=?");
            $stmt->execute([$name, $venue, $desc, $start, $end, $id]);
            flash('success', 'Event details updated.');
            header('Location: ' . baseUrl('admin/event_edit.php?id=' . $id));
            exit;
        }
    } elseif ($action === 'toggle_status') {
        $newStatus = $event['status'] === 'active' ? 'cancelled' : 'active';
        $stmt = $pdo->prepare("UPDATE events SET status=? WHERE id=?");
        $stmt->execute([$newStatus, $id]);
        flash('success', $newStatus === 'cancelled' ? 'Event cancelled.' : 'Event reactivated.');
        header('Location: ' . baseUrl('admin/event_edit.php?id=' . $id));
        exit;
    } elseif ($action === 'mark_completed') {
        $stmt = $pdo->prepare("UPDATE events SET status='completed' WHERE id=?");
        $stmt->execute([$id]);
        flash('success', 'Event marked as completed.');
        header('Location: ' . baseUrl('admin/event_edit.php?id=' . $id));
        exit;
    } elseif ($action === 'delete_event') {
        $stmt = $pdo->prepare("DELETE FROM events WHERE id=?");
        $stmt->execute([$id]);
        flash('success', 'Event and all its data were deleted.');
        header('Location: ' . baseUrl('admin/events.php'));
        exit;
    }
    // re-fetch after update
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $event = $stmt->fetch();
}

$sessions = $pdo->prepare("SELECT * FROM event_sessions WHERE event_id = ? ORDER BY start_time ASC");
$sessions->execute([$id]);
$sessions = $sessions->fetchAll();

$attendeeCount = $pdo->prepare("SELECT COUNT(*) c FROM attendees WHERE event_id=?");
$attendeeCount->execute([$id]);
$attendeeCount = (int)$attendeeCount->fetch()['c'];

$pageTitle = $event['name'];
$activeNav = 'events';
$showBack = true;
$backUrl = baseUrl('admin/events.php');
$topbarTitle = 'Event details';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">Event</span>
  <div class="flex-between">
    <h1 class="page-title" style="font-size:19px;"><?= e($event['name']) ?></h1>
    <?= eventStatusBadge($event['status']) ?>
  </div>
  <p class="page-sub"><?= formatDateRange($event['start_date'], $event['end_date']) ?><?= $event['venue'] ? ' · ' . e($event['venue']) : '' ?></p>
</div>

<?php if ($msg = flash('success')): ?><div class="toast success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="auth-error"><?= e($error) ?></div><?php endif; ?>

<div class="btn-block-row" style="margin-bottom:16px;">
  <a class="btn btn-outline" href="<?= baseUrl('admin/attendees.php?event_id=' . $id) ?>"><?= icon('users') ?> Attendees</a>
  <a class="btn btn-outline" href="<?= baseUrl('admin/reports.php?event_id=' . $id) ?>"><?= icon('chart') ?> Reports</a>
</div>
<a class="btn btn-ghost" href="<?= baseUrl('scan.php?event_id=' . $id) ?>" style="margin-bottom:20px;"><?= icon('scan') ?> Open scanner for this event</a>

<div class="section-title">Meal sessions</div>
<?php if (!$sessions): ?>
  <div class="card">
    <p class="text-dim" style="font-size:13px;margin-bottom:12px;">No sessions yet. Add breakfast, lunch, dinner or any custom window.</p>
    <a class="btn btn-primary" href="<?= baseUrl('admin/session_form.php?event_id=' . $id) ?>"><?= icon('plus') ?> Add first session</a>
  </div>
<?php else: ?>
  <?php foreach ($sessions as $s): ?>
    <div class="session-chip <?= e($s['session_type']) ?>" style="<?= $s['is_active'] ? '' : 'opacity:.55;' ?>">
      <span class="dot"></span>
      <span class="name"><?= e($s['session_name']) ?></span>
      <span class="time"><?= formatTime12($s['start_time']) ?> – <?= formatTime12($s['end_time']) ?></span>
      <?= $s['is_active'] ? '' : '<span class="badge badge-warning" style="margin-right:4px;">Paused</span>' ?>
      <form method="POST" action="<?= baseUrl('admin/session_toggle.php') ?>" style="display:inline;">
        <?= csrfField() ?>
        <input type="hidden" name="event_id" value="<?= $id ?>">
        <input type="hidden" name="session_id" value="<?= $s['id'] ?>">
        <button type="submit" class="icon-btn" style="width:30px;height:30px;" title="<?= $s['is_active'] ? 'Pause session' : 'Activate session' ?>">
          <?= $s['is_active'] ? icon('ban') : icon('check-circle') ?>
        </button>
      </form>
      <a class="icon-btn" style="width:30px;height:30px;" href="<?= baseUrl('admin/session_form.php?event_id=' . $id . '&id=' . $s['id']) ?>"><?= icon('edit') ?></a>
    </div>
  <?php endforeach; ?>
  <a class="btn btn-ghost" href="<?= baseUrl('admin/session_form.php?event_id=' . $id) ?>"><?= icon('plus') ?> Add another session</a>
<?php endif; ?>

<div class="section-title">Event details</div>
<form method="POST" class="card">
  <?= csrfField() ?>
  <input type="hidden" name="action" value="update_details">
  <div class="field">
    <label>Event name</label>
    <input type="text" name="name" value="<?= e($event['name']) ?>" required>
  </div>
  <div class="field">
    <label>Venue</label>
    <input type="text" name="venue" value="<?= e($event['venue']) ?>">
  </div>
  <div class="field">
    <label>Description</label>
    <textarea name="description"><?= e($event['description']) ?></textarea>
  </div>
  <div class="form-grid-2">
    <div class="field">
      <label>Start date</label>
      <input type="date" name="start_date" value="<?= e($event['start_date']) ?>" required>
    </div>
    <div class="field">
      <label>End date</label>
      <input type="date" name="end_date" value="<?= e($event['end_date']) ?>" required>
    </div>
  </div>
  <button class="btn btn-primary" type="submit">Save changes</button>
</form>

<div class="section-title">Danger zone</div>
<div class="card">
  <div class="flex-between" style="margin-bottom:14px;">
    <div>
      <div style="font-weight:600;font-size:13.5px;"><?= $event['status'] === 'active' ? 'Cancel this event' : 'Reactivate this event' ?></div>
      <div class="text-dim" style="font-size:12px;">Cancelling immediately stops all scanning for this event.</div>
    </div>
  </div>
  <form method="POST" style="margin-bottom:10px;">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="toggle_status">
    <button class="btn <?= $event['status'] === 'active' ? 'btn-danger' : 'btn-valid' ?>" type="submit"
      data-confirm="<?= $event['status'] === 'active' ? 'Cancel this event? Operators will no longer be able to scan for it.' : 'Reactivate this event?' ?>">
      <?= $event['status'] === 'active' ? icon('ban') . ' Cancel event' : icon('check-circle') . ' Reactivate event' ?>
    </button>
  </form>
  <form method="POST">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="delete_event">
    <button class="btn btn-outline" type="submit"
      data-confirm="Permanently delete this event, its <?= $attendeeCount ?> attendee(s), sessions and attendance history? This cannot be undone.">
      <?= icon('trash') ?> Delete event permanently
    </button>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
