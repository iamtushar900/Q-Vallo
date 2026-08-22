<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT a.*, e.name AS event_name, e.id AS event_id FROM attendees a
     INNER JOIN events e ON e.id = a.event_id WHERE a.id = ?"
);
$stmt->execute([$id]);
$attendee = $stmt->fetch();
if (!$attendee) {
    flash('error', 'Attendee not found.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}
if (!canManageEvent($pdo, (int)$attendee['event_id'])) {
    flash('error', 'You do not have access to that attendee.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid() && ($_POST['action'] ?? '') === 'delete') {
    $stmt = $pdo->prepare("DELETE FROM attendees WHERE id = ?");
    $stmt->execute([$id]);
    flash('success', 'Attendee removed.');
    header('Location: ' . baseUrl('admin/attendees.php?event_id=' . $attendee['event_id']));
    exit;
}

$qrPayload = json_encode(['c' => $attendee['unique_code'], 'n' => $attendee['full_name'], 'e' => (int)$attendee['event_id']]);

$pageTitle = $attendee['full_name'];
$activeNav = 'events';
$showBack = true;
$backUrl = baseUrl('admin/attendees.php?event_id=' . $attendee['event_id']);
$topbarTitle = 'QR Pass';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="ticket">
  <div class="ticket-top">
    <div class="ticket-event"><?= e($attendee['event_name']) ?></div>
    <div class="ticket-name"><?= e($attendee['full_name']) ?></div>
    <div class="ticket-meta">
      <div><span>Category</span><b><?= e($attendee['category']) ?></b></div>
      <?php if ($attendee['phone']): ?><div><span>Phone</span><b><?= e($attendee['phone']) ?></b></div><?php endif; ?>
    </div>
  </div>
  <div class="ticket-divider"></div>
  <div class="ticket-bottom">
    <div class="qr-box" id="qr-box"></div>
    <div class="ticket-code"><?= e($attendee['unique_code']) ?></div>
    <div class="ticket-actions">
      <button class="btn btn-primary" id="download-btn"><?= icon('download') ?> Download PNG</button>
    </div>
  </div>
</div>

<form method="POST" onsubmit="return confirm('Remove this attendee and invalidate their pass?');">
  <?= csrfField() ?>
  <input type="hidden" name="action" value="delete">
  <button class="btn btn-outline" type="submit"><?= icon('trash') ?> Remove attendee</button>
</form>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
  var qrData = <?= json_encode($qrPayload) ?>;
  new QRCode(document.getElementById('qr-box'), {
    text: qrData,
    width: 190,
    height: 190,
    colorDark: '#10121a',
    colorLight: '#ffffff',
    correctLevel: QRCode.CorrectLevel.M
  });

  document.getElementById('download-btn').addEventListener('click', function () {
    var canvas = document.querySelector('#qr-box canvas');
    if (!canvas) return;
    var link = document.createElement('a');
    link.download = <?= json_encode(preg_replace('/[^A-Za-z0-9_-]+/', '_', $attendee['full_name']) . '_qr.png') ?>;
    link.href = canvas.toDataURL('image/png');
    link.click();
  });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
