<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . baseUrl(isAdmin() ? 'admin/dashboard.php' : 'scan.php'));
} else {
    header('Location: ' . baseUrl('login.php'));
}
exit;
