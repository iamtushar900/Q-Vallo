<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$eventId = (int)($_GET['event_id'] ?? 0);
$pdo = getDB();

if (!canManageEvent($pdo, $eventId)) {
    jsonResponse(['attendees' => []], 403);
}

$stmt = $pdo->prepare("SELECT id, full_name, email, phone, category, unique_code FROM attendees WHERE event_id = ? ORDER BY full_name ASC");
$stmt->execute([$eventId]);
$rows = $stmt->fetchAll();

jsonResponse(['attendees' => $rows]);
