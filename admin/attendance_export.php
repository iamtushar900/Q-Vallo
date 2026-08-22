<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$eventId = (int)($_GET['event_id'] ?? 0);
$date = $_GET['date'] ?? date('Y-m-d');
$sessionFilter = (int)($_GET['session_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) { header('Location: ' . baseUrl('admin/reports.php')); exit; }
if (!canManageEvent($pdo, $eventId)) {
    header('Location: ' . baseUrl('admin/reports.php'));
    exit;
}

$sql = "SELECT a.full_name, a.email, a.phone, a.category, a.unique_code, es.session_name, at.attendance_date, at.scanned_at
        FROM attendance at
        INNER JOIN attendees a ON a.id = at.attendee_id
        INNER JOIN event_sessions es ON es.id = at.session_id
        WHERE at.event_id = ? AND at.attendance_date = ?";
$params = [$eventId, $date];
if ($sessionFilter) {
    $sql .= " AND at.session_id = ?";
    $params[] = $sessionFilter;
}
$sql .= " ORDER BY at.scanned_at ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $event['name']) . '_' . $date . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Full Name', 'Email', 'Phone', 'Category', 'Unique Code', 'Session', 'Date', 'Scanned At']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['full_name'], $r['email'], $r['phone'], $r['category'], $r['unique_code'],
        $r['session_name'], $r['attendance_date'], $r['scanned_at'],
    ]);
}
fclose($out);
exit;
