<?php
/**
 * Generic helper functions shared across admin pages and API endpoints.
 */

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function flash($key, $message = null) {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return;
    }
    if (!empty($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

/** Generates a unique, hard-to-guess code used to identify an attendee's QR */
function generateUniqueCode() {
    return strtoupper(bin2hex(random_bytes(6))) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
}

function formatDate($date) {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

function formatDateRange($start, $end) {
    if ($start === $end) return formatDate($start);
    return formatDate($start) . ' &ndash; ' . formatDate($end);
}

function formatTime12($time) {
    if (!$time) return '-';
    return date('h:i A', strtotime($time));
}

function eventStatusBadge($status) {
    $map = [
        'active'    => ['label' => 'Active',    'class' => 'badge-valid'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'badge-duplicate'],
        'completed' => ['label' => 'Completed', 'class' => 'badge-neutral'],
    ];
    $s = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-neutral'];
    return '<span class="badge ' . $s['class'] . '">' . e($s['label']) . '</span>';
}

/** Returns the session (row from event_sessions) currently active for "now", or null */
function getCurrentSessionForEvent(PDO $pdo, $eventId) {
    $now = date('H:i:s');
    $stmt = $pdo->prepare(
        "SELECT * FROM event_sessions
         WHERE event_id = ? AND is_active = 1 AND ? BETWEEN start_time AND end_time
         ORDER BY start_time ASC LIMIT 1"
    );
    $stmt->execute([$eventId, $now]);
    return $stmt->fetch() ?: null;
}

/**
 * Fetch all events a user is allowed to scan for.
 *   super_admin -> every active event
 *   admin       -> only the active events they created
 *   operator    -> only active events they've been explicitly assigned to
 */
function getScannableEvents(PDO $pdo, $userId, $isAdmin) {
    if (isSuperAdmin()) {
        $stmt = $pdo->query("SELECT * FROM events WHERE status = 'active' ORDER BY start_date DESC");
        return $stmt->fetchAll();
    }
    if ($isAdmin) {
        $stmt = $pdo->prepare("SELECT * FROM events WHERE status = 'active' AND created_by = ? ORDER BY start_date DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    $stmt = $pdo->prepare(
        "SELECT e.* FROM events e
         INNER JOIN operator_assignments oa ON oa.event_id = e.id
         WHERE oa.operator_id = ? AND e.status = 'active'
         ORDER BY e.start_date DESC"
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
