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
$resultSummary = null;
$handle = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid()) {
    if (empty($_FILES['csv_file']['tmp_name']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please choose a CSV file to upload.';
    } else {
        $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
        if (!$handle) {
            $error = 'Could not read that file.';
        } else {
            $header = fgetcsv($handle);
            if (!$header) {
                $error = 'The file appears to be empty.';
            } else {
                // normalize header names -> column index
                $colIndex = [];
                foreach ($header as $i => $h) {
                    $colIndex[strtolower(trim($h))] = $i;
                }
                $nameCol = $colIndex['full_name'] ?? $colIndex['name'] ?? null;

                if ($nameCol === null) {
                    $error = 'CSV must include a "full_name" (or "name") column. Download the sample template below for the exact format.';
                } else {
                    $emailCol = $colIndex['email'] ?? null;
                    $phoneCol = $colIndex['phone'] ?? null;
                    $catCol   = $colIndex['category'] ?? null;

                    $imported = 0;
                    $skipped = 0;

                    $pdo->beginTransaction();
                    $insert = $pdo->prepare(
                        "INSERT INTO attendees (event_id, full_name, email, phone, category, unique_code) VALUES (?,?,?,?,?,?)"
                    );

                    while (($row = fgetcsv($handle)) !== false) {
                        if (count(array_filter($row, fn($v) => trim((string)$v) !== '')) === 0) continue; // skip blank rows

                        $name = trim($row[$nameCol] ?? '');
                        if ($name === '') { $skipped++; continue; }

                        $email = $emailCol !== null ? trim($row[$emailCol] ?? '') : '';
                        $phone = $phoneCol !== null ? trim($row[$phoneCol] ?? '') : '';
                        $category = $catCol !== null ? (trim($row[$catCol] ?? '') ?: 'General') : 'General';

                        $code = generateUniqueCode();
                        $insert->execute([$eventId, $name, $email, $phone, $category, $code]);
                        $imported++;
                    }
                    $pdo->commit();
                    fclose($handle);

                    $resultSummary = ['imported' => $imported, 'skipped' => $skipped];
                }
            }
        }
        if ($handle && is_resource($handle)) fclose($handle);
    }
}

$pageTitle = 'Bulk Import';
$activeNav = 'events';
$showBack = true;
$backUrl = baseUrl('admin/attendees.php?event_id=' . $eventId);
$topbarTitle = $event['name'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow"><?= e($event['name']) ?></span>
  <h1 class="page-title">Bulk import attendees</h1>
  <p class="page-sub">Upload a CSV to register a large number of guests at once.</p>
</div>

<?php if ($error): ?><div class="auth-error"><?= e($error) ?></div><?php endif; ?>

<?php if ($resultSummary): ?>
  <div class="card" style="text-align:center;">
    <div class="result-icon" style="background:var(--valid-bg);color:var(--valid);margin:0 auto 12px;"><?= icon('check-circle') ?></div>
    <h3 style="margin-bottom:6px;"><?= $resultSummary['imported'] ?> attendees imported</h3>
    <?php if ($resultSummary['skipped']): ?>
      <p class="text-dim" style="font-size:12.5px;margin-bottom:16px;"><?= $resultSummary['skipped'] ?> row(s) skipped — missing a name.</p>
    <?php endif; ?>
    <div class="btn-block-row">
      <a class="btn btn-outline" href="<?= baseUrl('admin/attendees.php?event_id=' . $eventId) ?>">View attendees</a>
      <a class="btn btn-primary" href="<?= baseUrl('admin/qr_bulk.php?event_id=' . $eventId) ?>">Download QR passes</a>
    </div>
  </div>
<?php else: ?>

<form method="POST" enctype="multipart/form-data" class="card">
  <?= csrfField() ?>
  <input type="hidden" name="event_id" value="<?= $eventId ?>">
  <div class="upload-drop" style="margin-bottom:14px;">
    <?= icon('upload') ?>
    <div>Choose a CSV file from your device</div>
  </div>
  <div class="field">
    <input type="file" name="csv_file" accept=".csv" required>
  </div>
  <button class="btn btn-primary" type="submit"><?= icon('upload') ?> Import attendees</button>
</form>

<div class="section-title">CSV format</div>
<div class="card">
  <p class="text-dim" style="font-size:13px;margin-bottom:10px;">First row must be a header. Only <b>full_name</b> is required.</p>
  <div class="table-wrap" style="margin-bottom:14px;">
    <table class="report">
      <tr><th>full_name</th><th>email</th><th>phone</th><th>category</th></tr>
      <tr><td>Ananya Roy</td><td>ananya@mail.com</td><td>9876500001</td><td>VIP</td></tr>
      <tr><td>Rahul Sen</td><td></td><td>9876500002</td><td>General</td></tr>
    </table>
  </div>
  <a class="btn btn-ghost" href="<?= baseUrl('admin/sample_csv.php') ?>"><?= icon('file-csv') ?> Download sample template</a>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
