<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$eventId = (int)($_GET['event_id'] ?? 0);
$sessionId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) { header('Location: ' . baseUrl('admin/events.php')); exit; }
if (!canManageEvent($pdo, $eventId)) {
    flash('error', 'You do not have access to that event.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}

$vals = ['session_name' => '', 'session_type' => 'morning', 'start_time' => '07:00', 'end_time' => '11:00', 'is_active' => 1];
$editing = false;

if ($sessionId) {
    $stmt = $pdo->prepare("SELECT * FROM event_sessions WHERE id=? AND event_id=?");
    $stmt->execute([$sessionId, $eventId]);
    $existing = $stmt->fetch();
    if ($existing) {
        $vals = $existing;
        $editing = true;
    }
}

$presets = [
    'morning'   => ['label' => 'Morning (Breakfast)', 'start' => '07:00', 'end' => '11:00'],
    'afternoon' => ['label' => 'Afternoon (Lunch)',   'start' => '12:00', 'end' => '15:00'],
    'evening'   => ['label' => 'Evening (Dinner)',    'start' => '19:00', 'end' => '22:00'],
    'custom'    => ['label' => 'Custom session',      'start' => '', 'end' => ''],
];

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid()) {
    $name = trim($_POST['session_name'] ?? '');
    $type = $_POST['session_type'] ?? 'custom';
    $start = $_POST['start_time'] ?? '';
    $end = $_POST['end_time'] ?? '';
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if (!in_array($type, array_keys($presets), true)) $type = 'custom';

    if ($name === '' || !$start || !$end) {
        $error = 'Please fill in the session name and both times.';
    } elseif ($start >= $end) {
        $error = 'End time must be after start time.';
    } else {
        if ($editing) {
            $stmt = $pdo->prepare("UPDATE event_sessions SET session_name=?, session_type=?, start_time=?, end_time=?, is_active=? WHERE id=? AND event_id=?");
            $stmt->execute([$name, $type, $start, $end, $isActive, $sessionId, $eventId]);
            flash('success', 'Session updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO event_sessions (event_id, session_name, session_type, start_time, end_time, is_active) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$eventId, $name, $type, $start, $end, $isActive]);
            flash('success', 'Session added.');
        }
        header('Location: ' . baseUrl('admin/event_edit.php?id=' . $eventId));
        exit;
    }
    $vals = ['session_name' => $name, 'session_type' => $type, 'start_time' => $start, 'end_time' => $end, 'is_active' => $isActive];
}

$pageTitle = $editing ? 'Edit Session' : 'Add Session';
$activeNav = 'events';
$showBack = true;
$backUrl = baseUrl('admin/event_edit.php?id=' . $eventId);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow"><?= e($event['name']) ?></span>
  <h1 class="page-title"><?= $editing ? 'Edit session' : 'Add a session' ?></h1>
  <p class="page-sub">Applies every day within <?= formatDateRange($event['start_date'], $event['end_date']) ?>.</p>
</div>

<?php if ($error): ?><div class="auth-error"><?= e($error) ?></div><?php endif; ?>

<form method="POST" class="card">
  <?= csrfField() ?>
  <div class="field">
    <label>Session type</label>
    <select name="session_type" id="session_type" onchange="applyPreset(this.value)">
      <?php foreach ($presets as $key => $p): ?>
        <option value="<?= $key ?>" <?= $vals['session_type'] === $key ? 'selected' : '' ?>><?= e($p['label']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field">
    <label>Session name (shown to gate staff)</label>
    <input type="text" name="session_name" id="session_name" placeholder="e.g. Breakfast" value="<?= e($vals['session_name']) ?>" required>
  </div>
  <div class="form-grid-2">
    <div class="field">
      <label>Start time</label>
      <input type="time" name="start_time" id="start_time" value="<?= e(substr($vals['start_time'],0,5)) ?>" required>
    </div>
    <div class="field">
      <label>End time</label>
      <input type="time" name="end_time" id="end_time" value="<?= e(substr($vals['end_time'],0,5)) ?>" required>
    </div>
  </div>
  <div class="field">
    <label class="list-row" style="padding:12px 14px;background:var(--bg-elevated);border:1px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;margin:0;">
      <input type="checkbox" name="is_active" id="is_active" value="1" <?= !empty($vals['is_active']) ? 'checked' : '' ?> style="width:18px;height:18px;flex-shrink:0;">
      <div class="main">
        <div class="title" style="font-size:13.5px;">Session is active</div>
        <div class="sub">Uncheck to pause this session — scans during its time window will show "No active session" until you turn it back on.</div>
      </div>
    </label>
  </div>
  <p class="hint" style="margin-bottom:14px;">A guest can be validated once per session, per day. Times can be changed anytime.</p>
  <button class="btn btn-primary" type="submit"><?= $editing ? 'Save session' : 'Add session' ?></button>
</form>

<?php if ($editing): ?>
<form method="POST" action="<?= baseUrl('admin/session_delete.php') ?>" style="margin-top:12px;">
  <?= csrfField() ?>
  <input type="hidden" name="event_id" value="<?= $eventId ?>">
  <input type="hidden" name="session_id" value="<?= $sessionId ?>">
  <button class="btn btn-outline" type="submit" data-confirm="Delete this session? Past attendance for it will also be removed.">
    <?= icon('trash') ?> Delete this session
  </button>
</form>
<?php endif; ?>

<script>
  var PRESET_TIMES = <?= json_encode(array_map(function($p){ return ['start'=>$p['start'],'end'=>$p['end']]; }, $presets)) ?>;
  var PRESET_NAMES = { morning: 'Breakfast', afternoon: 'Lunch', evening: 'Dinner', custom: '' };
  function applyPreset(type) {
    if (type === 'custom') return;
    var t = PRESET_TIMES[type];
    if (t) {
      document.getElementById('start_time').value = t.start;
      document.getElementById('end_time').value = t.end;
    }
    var nameField = document.getElementById('session_name');
    if (!nameField.value) nameField.value = PRESET_NAMES[type];
  }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
