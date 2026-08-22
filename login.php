<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

if (isLoggedIn()) {
    header('Location: ' . baseUrl(isAdmin() ? 'admin/dashboard.php' : 'scan.php'));
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Enter both your username and password.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Incorrect username or password.';
        } elseif ($user['status'] !== 'active') {
            $error = 'This account has been disabled. Contact your admin.';
        } else {
            loginUser($user);
            header('Location: ' . baseUrl($user['role'] === 'admin' ? 'admin/dashboard.php' : 'scan.php'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<title>Sign in · <?= e(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">

<!-- PWA / add-to-homescreen -->
<link rel="manifest" href="<?= baseUrl('manifest.json') ?>">
<meta name="theme-color" content="#10121a">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= e(APP_NAME) ?>">
<link rel="apple-touch-icon" href="<?= baseUrl('assets/img/q-vallo.png') ?>">
<style>
.password-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.password-wrapper input {
    width: 100%;
    padding-right: 48px;
}

.toggle-password {
    position: absolute;
    right: 12px;
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
    transition: color 0.2s;
    font-size: 20px;
    line-height: 1;
}

.toggle-password:hover {
    color: #475569;
}

.toggle-password svg {
    width: 22px;
    height: 22px;
}

.logo-image {
    max-height: 100px;
    width: auto;
    margin-bottom: 8px;
}

.auth-logo {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 4px;
}

.brand-logo {
    display: flex;
    align-items: center;
    justify-content: center;
}

/* "Add as mobile app" panel — same look as the rest of the auth screen */
.install-panel {
    margin-top: 24px;
    padding: 14px 16px;
    border: 1px solid var(--border);
    background: var(--bg-elevated);
    border-radius: var(--radius-md);
    color: var(--text);
}
.install-panel .install-head {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 14px;
}
.install-panel .install-head svg { width: 20px; height: 20px; color: var(--brass-soft); }
.install-panel p {
    margin: 0 0 10px 0;
    font-size: 12.5px;
    color: var(--text-dim);
    line-height: 1.5;
}
.install-panel .btn { margin-top: 4px; }
.install-panel ol {
    margin: 0;
    padding-left: 18px;
    font-size: 12.5px;
    color: var(--text-dim);
    line-height: 1.55;
}
.install-panel ol b { color: var(--text); }
.install-panel .install-tabs {
    display: flex;
    gap: 6px;
    margin-bottom: 10px;
}
.install-panel .install-tab {
    flex: 1;
    padding: 6px 10px;
    border-radius: var(--radius-sm);
    background: var(--surface);
    border: 1px solid var(--border-soft);
    color: var(--text-dim);
    font-size: 12px;
    text-align: center;
    cursor: pointer;
    user-select: none;
}
.install-panel .install-tab.active {
    background: var(--brass-bg);
    color: var(--brass-soft);
    border-color: var(--brass);
}
.install-panel .install-body { display: none; }
.install-panel .install-body.active { display: block; }
.install-panel[hidden] { display: none !important; }
</style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-logo">
    <div class="brand-logo">
      <img src="assets/img/q-vallo.png" alt="<?= e(APP_NAME) ?>" class="logo-image" onerror="this.style.display='none'">
    </div>
    <div>
      <div class="name"><?= e(APP_NAME) ?></div>
      <div class="tag"><?= e(APP_TAGLINE) ?></div>
    </div>
  </div>

  <div class="auth-title">Welcome back</div>
  <p class="auth-sub">Sign in with the credentials your admin gave you.</p>

  <?php if ($error): ?>
    <div class="auth-error"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" autocomplete="off">
    <div class="field">
      <label>Username</label>
      <input type="text" name="username" placeholder="e.g. gate.desk1" required autofocus>
    </div>
    <div class="field">
      <label>Password</label>
      <div class="password-wrapper">
        <input type="password" name="password" id="password" placeholder="••••••••" required>
        <button type="button" class="toggle-password" id="togglePassword" aria-label="Toggle password visibility">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
          </svg>
        </button>
      </div>
    </div>
    <button class="btn btn-primary" type="submit">Sign in</button>
  </form>

  <p class="auth-foot">Attendees don't need an account — their QR pass is scanned at the door.</p>

  <div class="install-panel" id="install-panel">
    <div class="install-head">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
      </svg>
      Add as mobile app
    </div>
    <p>Install Q-Vallo on your phone's home screen so it opens instantly, full-screen, and stays signed in.</p>

    <button type="button" class="btn btn-primary" id="install-btn" style="display:none;">
      Install on this device
    </button>

    <div id="install-guide">
      <div class="install-tabs" role="tablist">
        <div class="install-tab active" data-tab="android" role="tab">Android</div>
        <div class="install-tab" data-tab="ios" role="tab">iPhone / iPad</div>
      </div>
      <div class="install-body active" data-body="android">
        <ol>
          <li>Tap the browser <b>⋮ menu</b> (top-right in Chrome).</li>
          <li>Choose <b>Install app</b> or <b>Add to Home screen</b>.</li>
          <li>Confirm — the app icon appears on your home screen.</li>
        </ol>
      </div>
      <div class="install-body" data-body="ios">
        <ol>
          <li>Open this page in <b>Safari</b> (not Chrome).</li>
          <li>Tap the <b>Share</b> button (square with an up arrow).</li>
          <li>Scroll down and tap <b>Add to Home Screen</b>.</li>
        </ol>
      </div>
    </div>
  </div>

  <p class="auth-foot">2026 All rights reserved Q-Vallo.</p>
</div>

<script>
// Register the service worker so this page becomes installable as a PWA.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register(<?= json_encode(baseUrl('assets/js/sw.js')) ?>).catch(function(){});
    });
}

// "Install as mobile app" handling.
// Chrome/Edge fire beforeinstallprompt when installable; iOS Safari doesn't,
// so we always show the platform tabs as a fallback.
(function () {
    let deferredPrompt = null;
    const installBtn = document.getElementById('install-btn');
    const panel = document.getElementById('install-panel');

    // If already installed as a PWA, hide the whole panel.
    if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone) {
        if (panel) panel.hidden = true;
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        if (installBtn) installBtn.style.display = 'inline-flex';
    });

    if (installBtn) {
        installBtn.addEventListener('click', async function () {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            try { await deferredPrompt.userChoice; } catch (e) {}
            deferredPrompt = null;
            installBtn.style.display = 'none';
        });
    }

    window.addEventListener('appinstalled', function () {
        if (panel) panel.hidden = true;
    });

    // Platform tabs
    document.querySelectorAll('.install-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            document.querySelectorAll('.install-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.install-body').forEach(b => b.classList.remove('active'));
            tab.classList.add('active');
            const target = document.querySelector('.install-body[data-body="' + tab.dataset.tab + '"]');
            if (target) target.classList.add('active');
        });
    });

    // Default the tabs to the visitor's platform.
    const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    if (isIOS) {
        const iosTab = document.querySelector('.install-tab[data-tab="ios"]');
        if (iosTab) iosTab.click();
    }
})();

document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    toggleBtn.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);

        // Update the eye icon
        const svg = toggleBtn.querySelector('svg');
        if (type === 'text') {
            // Eye with slash (hidden)
            svg.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
            `;
        } else {
            // Eye (visible)
            svg.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            `;
        }
    });
});
</script>
</body>
</html>