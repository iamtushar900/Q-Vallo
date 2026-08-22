<?php
/**
 * Authentication + session helpers.
 *
 * Session lifetime is set to 30 days and topped up on every request that
 * touches this file, so signed-in users are not kicked back to the login
 * screen every day. A "remember me" cookie carries the same 30-day window
 * across full browser restarts / device reboots.
 */

require_once __DIR__ . '/../config/database.php';

const REMEMBER_COOKIE      = 'qrv_remember';
const REMEMBER_LIFETIME    = 60 * 60 * 24 * 30; // 30 days
const SESSION_LIFETIME     = 60 * 60 * 24 * 30; // 30 days

if (session_status() === PHP_SESSION_NONE) {
    // Long-lived PHP session so the user isn't asked to sign in daily.
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
    ini_set('session.cookie_lifetime', (string)SESSION_LIFETIME);

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    // Refresh the cookie's Max-Age on every request so an active user's
    // login rolls forward instead of expiring exactly 30 days after login.
    if (!empty($_SESSION['user_id'])) {
        setcookie(session_name(), session_id(), [
            'expires'  => time() + SESSION_LIFETIME,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

function isLoggedIn() {
    if (isset($_SESSION['user_id'])) {
        return true;
    }
    return tryRestoreFromRememberCookie();
}

function isSuperAdmin() {
    return isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'super_admin';
}

/** True for admin OR super_admin. Kept name so existing pages keep working. */
function isAdmin() {
    if (!isset($_SESSION['user_id'])) return false;
    $role = $_SESSION['role'] ?? '';
    return $role === 'admin' || $role === 'super_admin';
}

function currentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function currentUserName() {
    return $_SESSION['full_name'] ?? '';
}

function currentUserRole() {
    return $_SESSION['role'] ?? '';
}

/**
 * Base URL path helper so links work whether the app sits at the domain
 * root or a sub-folder. Also strips any trailing / query-preceding `.php`
 * so every generated URL is extension-less — the root .htaccess rewrites
 * `/foo` back to `foo.php` internally, and 301-redirects any direct
 * `foo.php` GET to the pretty version.
 */
function baseUrl($path = '') {
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        // strip a trailing /admin or /api so links always resolve from the app root
        $script = preg_replace('#/(admin|api)$#', '', $script);
        $base = rtrim($script, '/');
    }
    // Drop the .php extension from generated URLs. Handles "foo.php",
    // "foo.php?x=1", and paths that are already extension-less.
    $path = preg_replace('#\.php(\?|$)#', '$1', $path);
    return $base . '/' . ltrim($path, '/');
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . baseUrl('login.php'));
        exit;
    }
}

/** Any admin (regular OR super) may enter. Kept name so existing pages keep working. */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . baseUrl('scan.php'));
        exit;
    }
}

/** Only the super-admin may enter. Regular admins get pushed back to their dashboard. */
function requireSuperAdmin() {
    requireLogin();
    if (!isSuperAdmin()) {
        header('Location: ' . baseUrl('admin/dashboard.php'));
        exit;
    }
}

/**
 * Ownership check used by scoped pages. Super-admins always pass.
 * Regular admins only pass when they created the event themselves.
 */
function canManageEvent(PDO $pdo, $eventId) {
    if (isSuperAdmin()) return true;
    if (!isAdmin())     return false;

    $stmt = $pdo->prepare("SELECT created_by FROM events WHERE id = ?");
    $stmt->execute([(int)$eventId]);
    $row = $stmt->fetch();
    if (!$row) return false;
    return (int)$row['created_by'] === (int)currentUserId();
}

/**
 * Same idea for user records (operators): super-admin can touch any,
 * a regular admin can only touch operators they themselves created.
 */
function canManageUser(PDO $pdo, $userId) {
    if (isSuperAdmin()) return true;
    if (!isAdmin())     return false;

    $stmt = $pdo->prepare("SELECT created_by FROM users WHERE id = ?");
    $stmt->execute([(int)$userId]);
    $row = $stmt->fetch();
    if (!$row) return false;
    return (int)$row['created_by'] === (int)currentUserId();
}

function loginUser(array $user, $remember = true) {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role']      = $user['role'];

    if ($remember) {
        issueRememberCookie((int)$user['id']);
    }
}

function logoutUser() {
    if (!empty($_SESSION['user_id'])) {
        clearRememberCookie((int)$_SESSION['user_id']);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/* ---------- Persistent "remember me" cookie ---------- */

function issueRememberCookie($userId) {
    try {
        $pdo = getDB();

        $selector  = bin2hex(random_bytes(8));   // 16 chars
        $validator = bin2hex(random_bytes(32));  // 64 chars, kept secret in the cookie
        $tokenHash = hash('sha256', $validator);
        $expiresAt = date('Y-m-d H:i:s', time() + REMEMBER_LIFETIME);

        $stmt = $pdo->prepare(
            "INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?,?,?,?)"
        );
        $stmt->execute([$userId, $selector, $tokenHash, $expiresAt]);

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        setcookie(REMEMBER_COOKIE, $selector . ':' . $validator, [
            'expires'  => time() + REMEMBER_LIFETIME,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } catch (Throwable $e) {
        // Table may not exist yet on very old installs — degrade silently,
        // the user just won't get the persistent cookie.
    }
}

function clearRememberCookie($userId) {
    if (!empty($_COOKIE[REMEMBER_COOKIE])) {
        [$selector, ] = array_pad(explode(':', $_COOKIE[REMEMBER_COOKIE], 2), 2, '');
        if ($selector !== '') {
            try {
                $pdo = getDB();
                $pdo->prepare("DELETE FROM remember_tokens WHERE selector = ? OR user_id = ?")
                    ->execute([$selector, (int)$userId]);
            } catch (Throwable $e) { /* ignore */ }
        }
    }
    setcookie(REMEMBER_COOKIE, '', [
        'expires'  => time() - 42000,
        'path'     => '/',
        'domain'   => '',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function tryRestoreFromRememberCookie() {
    if (empty($_COOKIE[REMEMBER_COOKIE])) return false;

    [$selector, $validator] = array_pad(explode(':', $_COOKIE[REMEMBER_COOKIE], 2), 2, '');
    if ($selector === '' || $validator === '') return false;

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare(
            "SELECT rt.*, u.id AS uid, u.username, u.full_name, u.role, u.status
               FROM remember_tokens rt
               INNER JOIN users u ON u.id = rt.user_id
              WHERE rt.selector = ? LIMIT 1"
        );
        $stmt->execute([$selector]);
        $row = $stmt->fetch();

        if (!$row) return false;

        if (strtotime($row['expires_at']) < time()) {
            $pdo->prepare("DELETE FROM remember_tokens WHERE id = ?")->execute([$row['id']]);
            return false;
        }
        if (!hash_equals($row['token_hash'], hash('sha256', $validator))) {
            return false;
        }
        if ($row['status'] !== 'active') {
            return false;
        }

        // Rotate the validator on each successful auto-login so a leaked cookie
        // can't be reused a second time.
        $newValidator = bin2hex(random_bytes(32));
        $newHash      = hash('sha256', $newValidator);
        $newExpires   = date('Y-m-d H:i:s', time() + REMEMBER_LIFETIME);
        $pdo->prepare("UPDATE remember_tokens SET token_hash = ?, expires_at = ? WHERE id = ?")
            ->execute([$newHash, $newExpires, $row['id']]);

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie(REMEMBER_COOKIE, $selector . ':' . $newValidator, [
            'expires'  => time() + REMEMBER_LIFETIME,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        // Populate the PHP session so downstream code Just Works.
        $_SESSION['user_id']   = (int)$row['uid'];
        $_SESSION['username']  = $row['username'];
        $_SESSION['full_name'] = $row['full_name'];
        $_SESSION['role']      = $row['role'];
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/* ---------- CSRF ---------- */

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

function csrfValid() {
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}
