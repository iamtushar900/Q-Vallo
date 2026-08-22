<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    jsonResponse(['status' => 'error'], 401);
}

$eventId = (int)($_GET['event_id'] ?? 0);
$pdo = getDB();

if (isSuperAdmin()) {
    // pass
} elseif (isAdmin()) {
    if (!canManageEvent($pdo, $eventId)) {
        jsonResponse(['status' => 'error', 'message' => 'Not your event'], 403);
    }
} else {
    $stmt = $pdo->prepare("SELECT id FROM operator_assignments WHERE operator_id = ? AND event_id = ?");
    $stmt->execute([currentUserId(), $eventId]);
    if (!$stmt->fetch()) {
        jsonResponse(['status' => 'error', 'message' => 'Not assigned'], 403);
    }
}

$session = getCurrentSessionForEvent($pdo, $eventId);

if ($session) {
    jsonResponse([
        'active'  => true,
        'label'   => $session['session_name'] . ' window · ' . formatTime12($session['start_time']) . ' – ' . formatTime12($session['end_time']),
    ]);
}
jsonResponse(['active' => false, 'label' => 'No session active right now']);
