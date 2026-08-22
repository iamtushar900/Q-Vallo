<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$eventId = (int)($_GET['event_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) { header('Location: ' . baseUrl('admin/events.php')); exit; }
if (!canManageEvent($pdo, $eventId)) {
    flash('error', 'You do not have access to that event.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) c FROM attendees WHERE event_id=?");
$countStmt->execute([$eventId]);
$total = (int)$countStmt->fetch()['c'];

$pageTitle = 'Download QR Passes';
$activeNav = 'events';
$showBack = true;
$backUrl = baseUrl('admin/attendees.php?event_id=' . $eventId);
$topbarTitle = $event['name'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow"><?= e($event['name']) ?></span>
  <h1 class="page-title">Download QR passes</h1>
  <p class="page-sub"><?= $total ?> attendee(s). Everything is generated in your browser and packed into one ZIP.</p>
</div>

<?php if ($total === 0): ?>
  <div class="empty-state">
    <?= icon('qr') ?>
    <div class="t">No attendees yet</div>
    <p>Add attendees or bulk import a CSV first.</p>
  </div>
<?php else: ?>

<div class="card text-center">
  <div class="result-icon" style="background:var(--brass-bg);color:var(--brass-soft);margin:0 auto 14px;"><?= icon('qr') ?></div>
  <h3 style="margin-bottom:6px;" id="status-title">Ready to generate <?= $total ?> passes</h3>
  <p class="text-dim" style="font-size:12.5px;margin-bottom:18px;" id="status-sub">Each PNG is named after the attendee so they're easy to hand out.</p>

  <div id="progress-wrap" style="display:none;margin-bottom:16px;">
    <div style="background:var(--surface-2);border-radius:20px;height:8px;overflow:hidden;">
      <div id="progress-bar" style="height:100%;width:0%;background:linear-gradient(90deg,var(--brass-soft),var(--brass));transition:width .15s;"></div>
    </div>
    <p class="text-dim" style="font-size:11.5px;margin-top:8px;" id="progress-label">0 / <?= $total ?></p>
  </div>

  <button class="btn btn-primary" id="generate-btn"><?= icon('download') ?> Generate &amp; download ZIP</button>
</div>

<!-- hidden staging area for QR rendering -->
<div id="qr-stage" style="position:absolute;left:-9999px;top:-9999px;"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script>
(function () {
  var eventId = <?= (int)$eventId ?>;
  var dataUrl = <?= json_encode(baseUrl('admin/attendees_data.php?event_id=' . $eventId)) ?>;
  var btn = document.getElementById('generate-btn');
  var progressWrap = document.getElementById('progress-wrap');
  var progressBar = document.getElementById('progress-bar');
  var progressLabel = document.getElementById('progress-label');
  var statusTitle = document.getElementById('status-title');
  var statusSub = document.getElementById('status-sub');
  var stage = document.getElementById('qr-stage');

  function sanitizeFilename(name) {
    return name.replace(/[^A-Za-z0-9_\-]+/g, '_').replace(/^_+|_+$/g, '') || 'guest';
  }

  function renderQrToCanvas(container, text) {
    container.innerHTML = '';
    new QRCode(container, {
      text: text, width: 300, height: 300,
      colorDark: '#10121a', colorLight: '#ffffff',
      correctLevel: QRCode.CorrectLevel.M
    });
    return container.querySelector('canvas');
  }

  btn.addEventListener('click', async function () {
    btn.disabled = true;
    statusTitle.textContent = 'Fetching attendee list…';
    statusSub.textContent = 'This may take a moment for large events.';

    let attendees;
    try {
      var res = await fetch(dataUrl);
      var data = await res.json();
      attendees = data.attendees || [];
    } catch (e) {
      statusTitle.textContent = 'Could not load attendees';
      btn.disabled = false;
      return;
    }

    if (!attendees.length) {
      statusTitle.textContent = 'No attendees to export';
      btn.disabled = false;
      return;
    }

    progressWrap.style.display = 'block';
    statusTitle.textContent = 'Generating QR codes…';
    statusSub.textContent = 'Please keep this tab open until the ZIP downloads.';

    var zip = new JSZip();
    var used = {};

    for (var i = 0; i < attendees.length; i++) {
      var a = attendees[i];
      var payload = JSON.stringify({ c: a.unique_code, n: a.full_name, e: eventId });
      var canvas = renderQrToCanvas(stage, payload);

      // wait one tick for the library to finish drawing
      await new Promise(function (r) { setTimeout(r, 15); });

      var dataURL = canvas.toDataURL('image/png').split(',')[1];
      var baseName = sanitizeFilename(a.full_name);
      var fname = baseName + '_' + a.unique_code.split('-')[0] + '.png';
      var n = 1;
      while (used[fname]) { fname = baseName + '_' + a.unique_code.split('-')[0] + '_' + (n++) + '.png'; }
      used[fname] = true;

      zip.file(fname, dataURL, { base64: true });

      var pct = Math.round(((i + 1) / attendees.length) * 100);
      progressBar.style.width = pct + '%';
      progressLabel.textContent = (i + 1) + ' / ' + attendees.length;
    }

    statusTitle.textContent = 'Packing ZIP file…';
    var content = await zip.generateAsync({ type: 'blob' });

    var link = document.createElement('a');
    link.href = URL.createObjectURL(content);
    link.download = <?= json_encode(preg_replace('/[^A-Za-z0-9_-]+/', '_', $event['name']) . '_qr_passes.zip') ?>;
    link.click();

    statusTitle.textContent = 'Done!';
    statusSub.textContent = attendees.length + ' QR passes downloaded as a ZIP.';
    btn.disabled = false;
    btn.textContent = 'Download again';
  });
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
