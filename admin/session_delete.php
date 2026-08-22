<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValid()) {
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}

$eventId = (int)($_POST['event_id'] ?? 0);
$sessionId = (int)($_POST['session_id'] ?? 0);

$pdo = getDB();
if (!canManageEvent($pdo, $eventId)) {
    flash('error', 'You do not have access to that event.');
    header('Location: ' . baseUrl('admin/events.php'));
    exit;
}
$stmt = $pdo->prepare("DELETE FROM event_sessions WHERE id = ? AND event_id = ?");
$stmt->execute([$sessionId, $eventId]);

flash('success', 'Session deleted.');
header('Location: ' . baseUrl('admin/event_edit.php?id=' . $eventId));
exit;
