<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValid()) {
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}

$eventId   = (int)($_POST['event_id'] ?? 0);
$sessionId = (int)($_POST['session_id'] ?? 0);

$pdo = getDB();
if (!canManageEvent($pdo, $eventId)) {
    flash('error', 'You do not have access to that event.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}
$stmt = $pdo->prepare("SELECT * FROM event_sessions WHERE id = ? AND event_id = ?");
$stmt->execute([$sessionId, $eventId]);
$session = $stmt->fetch();

if ($session) {
    $newState = $session['is_active'] ? 0 : 1;
    $upd = $pdo->prepare("UPDATE event_sessions SET is_active = ? WHERE id = ?");
    $upd->execute([$newState, $sessionId]);
    flash('success', $newState
        ? $session['session_name'] . ' is active again — attendees can be validated during its window.'
        : $session['session_name'] . ' is now paused — scans during its window will show "No active session."'
    );
}

header('Location: ' . baseUrl('admin/event_edit.php?id=' . $eventId));
exit;
