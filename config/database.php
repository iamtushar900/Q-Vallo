<?php
/**
 * Database connection settings.
 *
 * Every constant honors a same-named environment variable if it is set, so
 * platform hosts (Render, Fly, etc.) and this project's smoke tests can point
 * the app at a different database without editing this file.
 *
 * DB_DRIVER decides which PDO driver / dialect to use:
 *   mysql  – localhost / XAMPP / any shared MySQL host (the default)
 *   pgsql  – Supabase or any other Postgres server
 * All the app SQL is written to work on both. See docs/DEPLOY-SUPABASE.md.
 */
if (!defined('DB_DRIVER')) define('DB_DRIVER', strtolower(getenv('DB_DRIVER') ?: 'mysql'));
if (!defined('DB_HOST'))   define('DB_HOST',   getenv('DB_HOST')   ?: 'localhost');
if (!defined('DB_PORT'))   define('DB_PORT',   getenv('DB_PORT')   ?: (DB_DRIVER === 'pgsql' ? '5432' : '3306'));
if (!defined('DB_NAME'))   define('DB_NAME',   getenv('DB_NAME')   ?: 'qr_event_system');
if (!defined('DB_USER'))   define('DB_USER',   getenv('DB_USER')   ?: 'root');
if (!defined('DB_PASS'))   define('DB_PASS',   getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
/** Supabase requires SSL. Set DB_SSLMODE=require in the environment on Supabase. */
if (!defined('DB_SSLMODE')) define('DB_SSLMODE', getenv('DB_SSLMODE') ?: '');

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
            if (DB_DRIVER === 'pgsql') {
                $dsn = 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME;
                if (DB_SSLMODE !== '') $dsn .= ';sslmode=' . DB_SSLMODE;
            } else {
                $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            }
            $pdo = new PDO(
                $dsn,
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

/** True when the current connection is a Postgres server. */
if (!function_exists('dbIsPgsql')):
function dbIsPgsql() { return DB_DRIVER === 'pgsql'; }
endif;
