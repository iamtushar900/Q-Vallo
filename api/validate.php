<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    jsonResponse(['status' => 'error', 'message' => 'Session expired. Please log in again.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['status' => 'error', 'message' => 'Invalid request method.'], 405);
}

$rawCode = trim($_POST['code'] ?? '');
$eventId = (int)($_POST['event_id'] ?? 0);

if ($rawCode === '' || !$eventId) {
    jsonResponse(['status' => 'error', 'message' => 'Missing scan data.'], 400);
}

$pdo = getDB();

// --- authorization ---
// super_admin -> may scan any event
// admin       -> may scan events they created
// operator    -> may scan only the events they've been assigned to
if (isSuperAdmin()) {
    // pass
} elseif (isAdmin()) {
    if (!canManageEvent($pdo, $eventId)) {
        jsonResponse(['status' => 'error', 'message' => 'You do not own this event.']);
    }
} else {
    $stmt = $pdo->prepare("SELECT id FROM operator_assignments WHERE operator_id = ? AND event_id = ?");
    $stmt->execute([currentUserId(), $eventId]);
    if (!$stmt->fetch()) {
        jsonResponse(['status' => 'error', 'message' => 'You are not assigned to this event.']);
    }
}

// --- event checks ---
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$eventId]);
$event = $stmt->fetch();

if (!$event) {
    jsonResponse(['status' => 'error', 'message' => 'Event not found.']);
}
if ($event['status'] === 'cancelled') {
    jsonResponse(['status' => 'invalid', 'message' => 'This event has been cancelled.']);
}
if ($event['status'] === 'completed') {
    jsonResponse(['status' => 'invalid', 'message' => 'This event has already ended.']);
}

$today = date('Y-m-d');
if ($today < $event['start_date'] || $today > $event['end_date']) {
    jsonResponse(['status' => 'invalid', 'message' => 'This event is not running today.']);
}

// --- resolve the attendee from the scanned QR payload ---
// The QR may contain a bare code, or a small JSON envelope { "c": "<code>", ... }
$uniqueCode = $rawCode;
$decoded = json_decode($rawCode, true);
if (is_array($decoded) && !empty($decoded['c'])) {
    $uniqueCode = $decoded['c'];
}
$uniqueCode = strtoupper(trim($uniqueCode));

$stmt = $pdo->prepare("SELECT * FROM attendees WHERE unique_code = ? LIMIT 1");
$stmt->execute([$uniqueCode]);
$attendee = $stmt->fetch();

if (!$attendee) {
    jsonResponse(['status' => 'invalid', 'message' => 'This QR pass is not recognized.']);
}
if ((int)$attendee['event_id'] !== $eventId) {
    jsonResponse(['status' => 'invalid', 'message' => 'This pass belongs to a different event.']);
}

// --- figure out which session window "now" falls into ---
$session = getCurrentSessionForEvent($pdo, $eventId);
if (!$session) {
    jsonResponse([
        'status'  => 'no_session',
        'message' => 'No session is active right now.',
        'attendee_name' => $attendee['full_name'],
    ]);
}

// --- has this attendee already been marked for this session today? ---
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE attendee_id = ? AND session_id = ? AND attendance_date = ?");
$stmt->execute([$attendee['id'], $session['id'], $today]);
$existing = $stmt->fetch();

if ($existing) {
    jsonResponse([
        'status'        => 'duplicate',
        'message'       => 'Already enjoyed your food!',
        'attendee_name' => $attendee['full_name'],
        'category'      => $attendee['category'],
        'session_name'  => $session['session_name'],
        'scanned_at'    => date('h:i A', strtotime($existing['scanned_at'])),
    ]);
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO attendance (attendee_id, event_id, session_id, attendance_date, scanned_by)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$attendee['id'], $eventId, $session['id'], $today, currentUserId()]);
} catch (PDOException $e) {
    // race condition: two scans landed at the same instant - treat the second as a duplicate
    jsonResponse([
        'status'        => 'duplicate',
        'message'       => 'Already enjoyed your food!',
        'attendee_name' => $attendee['full_name'],
        'category'      => $attendee['category'],
        'session_name'  => $session['session_name'],
        'scanned_at'    => date('h:i A'),
    ]);
}

jsonResponse([
    'status'        => 'valid',
    'message'       => 'Valid entry',
    'attendee_name' => $attendee['full_name'],
    'category'      => $attendee['category'],
    'session_name'  => $session['session_name'],
    'time'          => date('h:i A'),
]);
