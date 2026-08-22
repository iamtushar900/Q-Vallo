<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$error = null;
$vals = ['name' => '', 'venue' => '', 'description' => '', 'start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d')];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        $error = 'Session expired, please try again.';
    } else {
        $vals['name']        = trim($_POST['name'] ?? '');
        $vals['venue']       = trim($_POST['venue'] ?? '');
        $vals['description'] = trim($_POST['description'] ?? '');
        $vals['start_date']  = $_POST['start_date'] ?? '';
        $vals['end_date']    = $_POST['end_date'] ?? '';

        if ($vals['name'] === '') {
            $error = 'Event name is required.';
        } elseif (!$vals['start_date'] || !$vals['end_date']) {
            $error = 'Please choose a start and end date.';
        } elseif ($vals['end_date'] < $vals['start_date']) {
            $error = 'End date cannot be before the start date.';
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO events (name, description, venue, start_date, end_date, status, created_by)
                 VALUES (?,?,?,?,?, 'active', ?)"
            );
            $stmt->execute([$vals['name'], $vals['description'], $vals['venue'], $vals['start_date'], $vals['end_date'], currentUserId()]);
            $newId = $pdo->lastInsertId();
            flash('success', 'Event created. Now add its meal sessions below.');
            header('Location: ' . baseUrl('admin/event_edit.php?id=' . $newId));
            exit;
        }
    }
}

$pageTitle = 'New Event';
$activeNav = 'events';
$showBack = true;
$backUrl = baseUrl('admin/events.php');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">New</span>
  <h1 class="page-title">Create an event</h1>
  <p class="page-sub">Sessions and attendees can be added right after.</p>
</div>

<?php if ($error): ?><div class="auth-error"><?= e($error) ?></div><?php endif; ?>

<form method="POST" class="card">
  <?= csrfField() ?>
  <div class="field">
    <label>Event name</label>
    <input type="text" name="name" placeholder="e.g. Annual Tech Conference 2026" value="<?= e($vals['name']) ?>" required>
  </div>
  <div class="field">
    <label>Venue</label>
    <input type="text" name="venue" placeholder="e.g. Grand Ballroom, Hotel Regency" value="<?= e($vals['venue']) ?>">
  </div>
  <div class="field">
    <label>Description</label>
    <textarea name="description" placeholder="Optional notes about this event"><?= e($vals['description']) ?></textarea>
  </div>
  <div class="form-grid-2">
    <div class="field">
      <label>Start date</label>
      <input type="date" name="start_date" value="<?= e($vals['start_date']) ?>" required>
    </div>
    <div class="field">
      <label>End date</label>
      <input type="date" name="end_date" value="<?= e($vals['end_date']) ?>" required>
    </div>
  </div>
  <p class="hint" style="margin-bottom:14px;">Sessions (breakfast, lunch, dinner...) apply every day within this date range and can be adjusted anytime.</p>
  <button class="btn btn-primary" type="submit">Create event</button>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
