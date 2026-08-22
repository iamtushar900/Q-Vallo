<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo = getDB();
$events = getScannableEvents($pdo, currentUserId(), isAdmin());

$eventId = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$selectedEvent = null;
foreach ($events as $ev) {
    if ((int)$ev['id'] === $eventId) { $selectedEvent = $ev; break; }
}
if (!$selectedEvent && count($events) === 1) {
    $selectedEvent = $events[0];
}

$currentSession = $selectedEvent ? getCurrentSessionForEvent($pdo, $selectedEvent['id']) : null;

$pageTitle     = 'Scan';
$activeNav     = 'scan';
$skipPageClose = (bool)$selectedEvent; // full-bleed camera screen closes .page itself below
require_once __DIR__ . '/includes/header.php';

if (!$events) {
    ?>
    <div class="empty-state">
      <?= icon('scan') ?>
      <div class="t">No event assigned yet</div>
      <p>Ask your admin to assign you to an active event before you can start scanning.</p>
    </div>
    <?php
} elseif (!$selectedEvent) {
    ?>
    <div class="page-head">
      <span class="eyebrow">Choose an event</span>
      <h1 class="page-title">Which gate are you working?</h1>
      <p class="page-sub">Pick the event you want to scan attendance for.</p>
    </div>
    <div class="card" style="padding:6px 12px;">
      <?php foreach ($events as $ev): ?>
        <a class="list-row" href="<?= baseUrl('scan.php?event_id=' . $ev['id']) ?>">
          <div class="avatar"><?= icon('calendar') ?></div>
          <div class="main">
            <div class="title"><?= e($ev['name']) ?></div>
            <div class="sub"><?= formatDateRange($ev['start_date'], $ev['end_date']) ?></div>
          </div>
          <div class="chev"><?= icon('chevron-right') ?></div>
        </a>
      <?php endforeach; ?>
    </div>
    <?php
} else {
    ?>
    </div><?php /* manually close .page — this screen is full-bleed */ ?>

    <div class="scan-screen">
      <div class="scan-context">
        <span class="live-dot"></span>
        <div class="info">
          <b><?= e($selectedEvent['name']) ?></b>
          <span id="session-label">
            <?= $currentSession
                ? e($currentSession['session_name']) . ' window · ' . formatTime12($currentSession['start_time']) . ' – ' . formatTime12($currentSession['end_time'])
                : 'No session active right now' ?>
          </span>
        </div>
        <?php if (count($events) > 1): ?>
          <a href="<?= baseUrl('scan.php') ?>" class="icon-btn" style="margin-left:auto"><?= icon('chevron-left') ?></a>
        <?php endif; ?>
      </div>

      <div class="scan-camera-wrap">
        <div id="qr-reader"></div>
        <div class="scan-frame">
          <div class="scan-corners">
            <span class="corner-tl"></span><span class="corner-tr"></span>
            <span class="corner-bl"></span><span class="corner-br"></span>
          </div>
          <div class="scan-laser"></div>
        </div>
        <div class="scan-hint">POINT CAMERA AT ATTENDEE'S QR PASS</div>
      </div>
    </div>

    <div id="result-overlay" class="result-overlay">
      <div id="result-modal" class="result-modal">
        <div class="result-icon" id="result-icon"></div>
        <div class="result-title" id="result-title">—</div>
        <div class="result-name" id="result-name"></div>
        <div class="result-tags" id="result-tags"></div>
        <div class="result-last-scan" id="result-last-scan" style="display:none;"></div>
        <button class="btn btn-primary" id="scan-again-btn">Scan next pass</button>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
      window.SCAN_EVENT_ID = <?= (int)$selectedEvent['id'] ?>;
      window.VALIDATE_URL = <?= json_encode(baseUrl('api/validate.php')) ?>;
      window.SESSION_STATUS_URL = <?= json_encode(baseUrl('api/session_status.php?event_id=' . $selectedEvent['id'])) ?>;
    </script>
    <script src="<?= baseUrl('assets/js/scan.js') ?>"></script>
    <?php
}

require_once __DIR__ . '/includes/footer.php';
?>