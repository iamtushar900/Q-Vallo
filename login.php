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
/* ---------- Intro-video overlay ---------------------------------------
   Fires once per tab session (sessionStorage), muted autoplay, no
   controls, self-dismisses when the video ends or after 10s if the
   file 404s / stalls. Set hidden until JS decides to show it so a slow
   JS load doesn't strand users behind a black screen. -------------- */
.intro-overlay {
    position: fixed; inset: 0; z-index: 999;
    background: #000;
    display: none;
    align-items: center; justify-content: center;
}
.intro-overlay.on { display: flex; }
.intro-overlay video {
    max-width: 100%; max-height: 100%;
    width: auto; height: auto;
    object-fit: contain;
}

/* ---------- Login layout --------------------------------------------- */
.auth-wrap {
    display: flex;
    flex-direction: column;
    gap: 18px;
}
.auth-brand {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 4px;
}
.auth-brand .brand-logo {
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.auth-brand .logo-image {
    max-height: 68px; width: auto; display: block;
}
.auth-brand .name  { font-family: var(--font-display); font-weight: 800; font-size: 22px; line-height: 1.1; }
.auth-brand .tag   { font-size: 11.5px; color: var(--text-dim); margin-top: 2px; letter-spacing: .3px; }

.auth-title { margin: 8px 0 -4px; }

form .field { margin-bottom: 14px; }

.password-wrapper { position: relative; display: flex; align-items: center; }
.password-wrapper input { width: 100%; padding-right: 48px; }
.toggle-password {
    position: absolute; right: 12px;
    background: none; border: none; cursor: pointer;
    padding: 4px;
    display: flex; align-items: center; justify-content: center;
    color: #94a3b8;
    transition: color 0.2s;
    line-height: 1;
}
.toggle-password:hover { color: #cbd5e1; }
.toggle-password svg { width: 22px; height: 22px; }

/* Install-as-app: collapsed by default so the screen isn't crowded. */
.install-toggle {
    display: flex; align-items: center; justify-content: space-between;
    padding: 12px 14px;
    background: var(--bg-elevated);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    cursor: pointer;
    user-select: none;
    color: var(--text);
    font-size: 13.5px; font-weight: 600;
}
.install-toggle .left { display: flex; align-items: center; gap: 10px; }
.install-toggle svg.icon { width: 18px; height: 18px; color: var(--brass-soft); }
.install-toggle .chevron {
    width: 18px; height: 18px; color: var(--text-dim);
    transition: transform .2s;
}
.install-toggle.open .chevron { transform: rotate(180deg); }

.install-body-wrap { display: none; margin-top: 10px; }
.install-body-wrap.open { display: block; }
.install-body-wrap .btn { margin-bottom: 10px; }
.install-tabs { display: flex; gap: 6px; margin-bottom: 10px; }
.install-tab {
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
.install-tab.active {
    background: var(--brass-bg);
    color: var(--brass-soft);
    border-color: var(--brass);
}
.install-body { display: none; }
.install-body.active { display: block; }
.install-body ol {
    margin: 0; padding-left: 18px;
    font-size: 12.5px; color: var(--text-dim); line-height: 1.55;
}
.install-body ol b { color: var(--text); }
.install-panel-outer[hidden] { display: none !important; }

/* Compact single-line footer at the very bottom */
.auth-footer {
    margin-top: 12px;
    text-align: center;
    font-size: 11.5px;
    color: var(--text-faint);
    line-height: 1.6;
}
.auth-footer a {
    color: var(--brass-soft);
    text-decoration: none;
}
.auth-footer a:hover { text-decoration: underline; }
.auth-footer .sep { margin: 0 8px; opacity: .5; }
</style>
</head>
<body>

<!-- Intro video (muted autoplay, no controls, once per tab session) -->
<div class="intro-overlay" id="intro-overlay" aria-hidden="true">
  <video id="intro-video" muted playsinline preload="auto">
    <source src="<?= baseUrl('assets/q-vallo-intro.mp4') ?>" type="video/mp4">
  </video>
</div>

<div class="auth-wrap">
  <div class="auth-brand">
    <div class="brand-logo">
      <img src="assets/img/q-vallo.png" alt="<?= e(APP_NAME) ?>" class="logo-image" onerror="this.style.display='none'">
    </div>
    <div>
      <div class="name"><?= e(APP_NAME) ?></div>
      <div class="tag"><?= e(APP_TAGLINE) ?></div>
    </div>
  </div>

  <div class="auth-title">Welcome back</div>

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

  <div class="install-panel-outer" id="install-panel">
    <div class="install-toggle" id="install-toggle" role="button" aria-expanded="false" tabindex="0">
      <div class="left">
        <svg class="icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
        </svg>
        Install as mobile app
      </div>
      <svg class="chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
      </svg>
    </div>
    <div class="install-body-wrap" id="install-body-wrap">
      <button type="button" class="btn btn-primary" id="install-btn" style="display:none;">
        Install on this device
      </button>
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

  <div class="auth-footer">
    Developed by <a href="https://www.linkedin.com/in/tushar-ranjan-mallick-aaa486270" target="_blank" rel="noopener">Tushar Ranjan Mallick</a>
    <span class="sep">·</span>
    © 2026 <?= e(APP_NAME) ?>
  </div>
</div>

<script>
// ---------- Intro video: once per tab session, muted, no controls ----
(function () {
    const KEY = 'qv_intro_played_v1';
    const overlay = document.getElementById('intro-overlay');
    const video = document.getElementById('intro-video');
    if (!overlay || !video) return;

    // If PWA is installed and page is running standalone, skip the video —
    // gate staff pulling their phones out don't want to sit through it.
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
    if (standalone || sessionStorage.getItem(KEY)) return;

    let done = false;
    const finish = function () {
        if (done) return;
        done = true;
        sessionStorage.setItem(KEY, '1');
        overlay.classList.remove('on');
        // Free memory
        try { video.pause(); video.removeAttribute('src'); video.load(); } catch (e) {}
    };

    overlay.classList.add('on');
    // Autoplay only works when muted; keep it muted.
    video.muted = true;
    const play = video.play();
    if (play && typeof play.catch === 'function') play.catch(finish);

    video.addEventListener('ended', finish);
    video.addEventListener('error', finish);
    // Safety cap: if the video stalls or 404s, don't lock the user out.
    setTimeout(finish, 10000);
})();

// Register the service worker so this page becomes installable as a PWA.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register(<?= json_encode(baseUrl('assets/js/sw.js')) ?>).catch(function(){});
    });
}

// "Install as mobile app" handling. Chrome/Edge fire beforeinstallprompt
// when installable; iOS Safari doesn't, so we always show the platform
// tabs as a fallback inside the collapsed section.
(function () {
    let deferredPrompt = null;
    const installBtn   = document.getElementById('install-btn');
    const panel        = document.getElementById('install-panel');
    const toggle       = document.getElementById('install-toggle');
    const bodyWrap     = document.getElementById('install-body-wrap');

    // If already installed as a PWA, hide the whole panel.
    if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone) {
        if (panel) panel.hidden = true;
    }

    // Collapsible section
    function setOpen(open) {
        toggle.classList.toggle('open', open);
        bodyWrap.classList.toggle('open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (toggle) {
        toggle.addEventListener('click', function () {
            setOpen(!bodyWrap.classList.contains('open'));
        });
        toggle.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle.click(); }
        });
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

// Password visibility toggle
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    toggleBtn.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);

        const svg = toggleBtn.querySelector('svg');
        if (type === 'text') {
            svg.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
            `;
        } else {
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
