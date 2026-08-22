<?php
/**
 * Database connection settings.
 * Edit these four values to match your hosting / XAMPP / server setup.
 *
 * Each constant honors a same-named environment variable if it's set, so
 * container hosts (and this project's smoke tests) can point the app at a
 * different database without editing this file.
 */
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'qr_event_system');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

/**
 * App-wide settings
 */
define('APP_NAME', 'Q-Vallo');
define('APP_TAGLINE', 'QR Food & Attendance Validation');

/**
 * Returns a shared PDO connection (created once per request).
 */
if (!function_exists('getDB')):
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die('Database connection failed. Please check config/database.php. (' . htmlspecialchars($e->getMessage()) . ')');
        }
    }
    return $pdo;
}
endif;
