<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$eventId = (int)($_GET['event_id'] ?? $_POST['event_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) { header('Location: ' . baseUrl('admin/events.php')); exit; }
if (!canManageEvent($pdo, $eventId)) {
    flash('error', 'You do not have access to that event.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}

$error = null;
$vals = ['full_name' => '', 'email' => '', 'phone' => '', 'category' => 'General'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid()) {
    $vals['full_name'] = trim($_POST['full_name'] ?? '');
    $vals['email']     = trim($_POST['email'] ?? '');
    $vals['phone']     = trim($_POST['phone'] ?? '');
    $vals['category']  = trim($_POST['category'] ?? '') ?: 'General';

    if ($vals['full_name'] === '') {
        $error = 'Full name is required.';
    } else {
        $code = generateUniqueCode();
        $stmt = $pdo->prepare(
            "INSERT INTO attendees (event_id, full_name, email, phone, category, unique_code) VALUES (?,?,?,?,?,?)"
        );
        $stmt->execute([$eventId, $vals['full_name'], $vals['email'], $vals['phone'], $vals['category'], $code]);
        $newId = $pdo->lastInsertId();
        flash('success', 'Attendee added. Their QR pass is ready below.');
        header('Location: ' . baseUrl('admin/qr_view.php?id=' . $newId));
        exit;
    }
}

$pageTitle = 'Add Attendee';
$activeNav = 'events';
$showBack = true;
$backUrl = baseUrl('admin/attendees.php?event_id=' . $eventId);
$topbarTitle = $event['name'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow"><?= e($event['name']) ?></span>
  <h1 class="page-title">Add an attendee</h1>
  <p class="page-sub">A unique QR pass is generated automatically.</p>
</div>

<?php if ($error): ?><div class="auth-error"><?= e($error) ?></div><?php endif; ?>

<form method="POST" class="card">
  <?= csrfField() ?>
  <input type="hidden" name="event_id" value="<?= $eventId ?>">
  <div class="field">
    <label>Full name</label>
    <input type="text" name="full_name" placeholder="e.g. Ananya Roy" value="<?= e($vals['full_name']) ?>" required>
  </div>
  <div class="form-grid-2">
    <div class="field">
      <label>Email</label>
      <input type="email" name="email" placeholder="optional" value="<?= e($vals['email']) ?>">
    </div>
    <div class="field">
      <label>Phone</label>
      <input type="tel" name="phone" placeholder="optional" value="<?= e($vals['phone']) ?>">
    </div>
  </div>
  <div class="field">
    <label>Category / ticket type</label>
    <input type="text" name="category" placeholder="General, VIP, Speaker…" value="<?= e($vals['category']) ?>">
  </div>
  <button class="btn btn-primary" type="submit"><?= icon('qr') ?> Generate QR pass</button>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
