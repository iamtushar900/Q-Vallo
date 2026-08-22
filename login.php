<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/hits.php';

// Count this open. Cheap: one flock + one write. Runs before any redirect
// so a logged-in user hitting the URL still counts.
recordLoginHit();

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

// Absolute URL — used for canonical + OG so social previews work anywhere.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
       || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$canonical = $scheme . '://' . $host . baseUrl('login.php');
$ogImage   = $scheme . '://' . $host . baseUrl('assets/img/q-vallo.png');

$metaDesc = 'Q-Vallo — mobile-first QR pass validation for events. Scan attendee QR codes at the gate to prevent double meal servings and duplicate check-ins. Per-admin event scoping, super-admin controls, installable as a mobile app.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<title>Q-Vallo · QR Attendance &amp; Meal Validation for Events</title>

<!-- SEO -->
<meta name="description" content="<?= e($metaDesc) ?>">
<meta name="keywords" content="QR attendance, event check-in, meal validation, QR pass scanner, gate check-in, event management, attendance app, Q-Vallo">
<meta name="author" content="Tushar Ranjan Mallick">
<link rel="canonical" href="<?= e($canonical) ?>">

<!-- Open Graph -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="Q-Vallo">
<meta property="og:title" content="Q-Vallo — QR Attendance &amp; Meal Validation">
<meta property="og:description" content="<?= e($metaDesc) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:locale" content="en_US">

<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Q-Vallo — QR Attendance &amp; Meal Validation">
<meta name="twitter:description" content="<?= e($metaDesc) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">

<!-- Structured data — tells Google this is a WebApplication -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebApplication",
  "name": "Q-Vallo",
  "description": <?= json_encode($metaDesc) ?>,
  "url": <?= json_encode($canonical) ?>,
  "applicationCategory": "BusinessApplication",
  "operatingSystem": "Any (Web)",
  "browserRequirements": "Requires a modern mobile or desktop browser",
  "offers": { "@type": "Offer", "price": "0", "priceCurrency": "USD" },
  "author": {
    "@type": "Person",
    "name": "Tushar Ranjan Mallick",
    "url": "https://www.linkedin.com/in/tushar-ranjan-mallick-aaa486270"
  }
}
</script>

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
/* ---------- Intro-video overlay ---------------------------------- */
.intro-overlay {
    position: fixed; inset: 0; z-index: 999;
    background: #000;
    display: none;
    align-items: center; justify-content: center;
}
.intro-overlay.on { display: flex; }
.intro-overlay video { max-width: 100%; max-height: 100%; object-fit: contain; }

/* ---------- Page frame ------------------------------------------- */
body {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
    background:
      radial-gradient(1200px 500px at 50% -200px, rgba(205,162,56,.12), transparent 60%),
      #0a0c12;
}

/* Card container replaces the old flat .auth-wrap */
.login-card {
    width: 100%;
    max-width: 400px;
    background: linear-gradient(180deg, var(--bg-elevated) 0%, var(--bg) 100%);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 26px 22px 22px;
    box-shadow: 0 20px 50px rgba(0,0,0,.45), 0 0 0 1px rgba(255,255,255,.02) inset;
}

/* ---------- Brand row ------------------------------------------- */
.brand-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 18px;
    margin-bottom: 18px;
    border-bottom: 1px solid var(--border-soft);
}
.brand-row .logo-image { max-height: 52px; width: auto; display: block; }
.brand-row .name { font-family: var(--font-display); font-weight: 800; font-size: 20px; line-height: 1.1; letter-spacing: .3px; }
.brand-row .tag  { font-size: 11px; color: var(--text-dim); margin-top: 3px; letter-spacing: .4px; text-transform: uppercase; }

/* ---------- Form heading + form -------------------------------- */
.login-title {
    font-family: var(--font-display);
    font-weight: 700;
    font-size: 20px;
    margin-bottom: 4px;
    color: var(--text);
}
.login-hint {
    font-size: 12.5px;
    color: var(--text-dim);
    margin-bottom: 18px;
}
form.login-form .field { margin-bottom: 14px; }
form.login-form .field label {
    display: block;
    font-size: 11.5px;
    color: var(--text-dim);
    margin-bottom: 6px;
    letter-spacing: .3px;
    font-weight: 600;
    text-transform: uppercase;
}
form.login-form input[type="text"],
form.login-form input[type="password"] {
    width: 100%;
}
form.login-form .btn-primary {
    margin-top: 6px;
    padding-top: 12px;
    padding-bottom: 12px;
    font-weight: 700;
    letter-spacing: .3px;
}

.password-wrapper { position: relative; display: flex; align-items: center; }
.password-wrapper input { width: 100%; padding-right: 46px; }
.toggle-password {
    position: absolute; right: 10px;
    background: none; border: none; cursor: pointer;
    padding: 4px;
    display: flex; align-items: center; justify-content: center;
    color: #94a3b8;
    line-height: 1;
}
.toggle-password:hover { color: #cbd5e1; }
.toggle-password svg { width: 20px; height: 20px; }

/* ---------- Divider ------------------------------------------- */
.card-divider {
    margin: 20px -22px 0;
    padding: 16px 22px 0;
    border-top: 1px solid var(--border-soft);
}

/* ---------- Install-as-app (collapsed) ------------------------ */
.install-toggle {
    display: flex; align-items: center; justify-content: space-between;
    padding: 10px 12px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    cursor: pointer;
    user-select: none;
    color: var(--text);
    font-size: 13px; font-weight: 600;
}
.install-toggle .left { display: flex; align-items: center; gap: 10px; }
.install-toggle svg.icon { width: 17px; height: 17px; color: var(--brass-soft); }
.install-toggle .chevron { width: 17px; height: 17px; color: var(--text-dim); transition: transform .2s; }
.install-toggle.open .chevron { transform: rotate(180deg); }

.install-body-wrap { display: none; margin-top: 10px; }
.install-body-wrap.open { display: block; }
.install-body-wrap .btn { margin-bottom: 10px; }
.install-tabs { display: flex; gap: 6px; margin-bottom: 10px; }
.install-tab {
    flex: 1; padding: 5px 8px;
    border-radius: var(--radius-sm);
    background: var(--surface-2);
    border: 1px solid var(--border-soft);
    color: var(--text-dim);
    font-size: 11.5px;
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
    font-size: 12px; color: var(--text-dim); line-height: 1.55;
}
.install-body ol b { color: var(--text); }
.install-panel-outer[hidden] { display: none !important; }

/* ---------- Footer -------------------------------------------- */
.card-footer {
    margin-top: 18px;
    text-align: center;
    font-size: 11px;
    color: var(--text-faint);
    line-height: 1.6;
}
.card-footer a { color: var(--brass-soft); text-decoration: none; }
.card-footer a:hover { text-decoration: underline; }
.card-footer .sep { margin: 0 6px; opacity: .5; }
.card-footer .line { display: block; }
</style>
</head>
<body>

<!-- Intro video (muted autoplay, no controls, once per tab session) -->
<div class="intro-overlay" id="intro-overlay" aria-hidden="true">
  <video id="intro-video" muted playsinline preload="auto">
    <source src="<?= baseUrl('assets/q-vallo-intro.mp4') ?>" type="video/mp4">
  </video>
</div>

<main class="login-card">
  <div class="brand-row">
    <img src="assets/img/q-vallo.png" alt="<?= e(APP_NAME) ?>" class="logo-image" onerror="this.style.display='none'">
    <div>
      <div class="name"><?= e(APP_NAME) ?></div>
      <div class="tag"><?= e(APP_TAGLINE) ?></div>
    </div>
  </div>

  <div class="login-title">Welcome back</div>
  <div class="login-hint">Sign in with the credentials your admin gave you.</div>

  <?php if ($error): ?>
    <div class="auth-error" style="margin-bottom:14px;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" autocomplete="off" class="login-form">
    <div class="field">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" placeholder="e.g. gate.desk1" required autofocus>
    </div>
    <div class="field">
      <label for="password">Password</label>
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
    <button class="btn btn-primary" type="submit" style="width:100%;">Sign in</button>
  </form>

  <div class="card-divider">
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
  </div>

  <div class="card-footer">
    <span class="line">
      Developed by
      <a href="https://www.linkedin.com/in/tushar-ranjan-mallick-aaa486270" target="_blank" rel="noopener">Tushar Ranjan Mallick</a>
    </span>
    <span class="line">© 2026 <?= e(APP_NAME) ?> · All rights reserved</span>
  </div>
</main>

<script>
// ---------- Intro video: once per tab session, muted, no controls ----
(function () {
    const KEY = 'qv_intro_played_v1';
    const overlay = document.getElementById('intro-overlay');
    const video = document.getElementById('intro-video');
    if (!overlay || !video) return;

    // Skip when already installed as a PWA — gate staff need fast access.
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
    if (standalone || sessionStorage.getItem(KEY)) return;

    let done = false;
    const finish = function () {
        if (done) return;
        done = true;
        sessionStorage.setItem(KEY, '1');
        overlay.classList.remove('on');
        try { video.pause(); video.removeAttribute('src'); video.load(); } catch (e) {}
    };

    overlay.classList.add('on');
    video.muted = true;
    const play = video.play();
    if (play && typeof play.catch === 'function') play.catch(finish);

    video.addEventListener('ended', finish);
    video.addEventListener('error', finish);
    setTimeout(finish, 10000);
})();

// ---------- Geo tally: fire-and-forget after paint ------------------
// The server-side counter already incremented on this page load. This
// small async call resolves the visitor's country/region and merges the
// tally into the same JSON file. Doesn't block anything.
window.addEventListener('load', function () {
    setTimeout(function () {
        try { fetch(<?= json_encode(baseUrl('api/hit_geo.php')) ?>, { credentials: 'omit', cache: 'no-store' }); } catch (e) {}
    }, 400);
});

// ---------- PWA / install-app UI -----------------------------------
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register(<?= json_encode(baseUrl('assets/js/sw.js')) ?>).catch(function(){});
    });
}

(function () {
    let deferredPrompt = null;
    const installBtn   = document.getElementById('install-btn');
    const panel        = document.getElementById('install-panel');
    const toggle       = document.getElementById('install-toggle');
    const bodyWrap     = document.getElementById('install-body-wrap');

    if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone) {
        if (panel) panel.hidden = true;
    }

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

    document.querySelectorAll('.install-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            document.querySelectorAll('.install-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.install-body').forEach(b => b.classList.remove('active'));
            tab.classList.add('active');
            const target = document.querySelector('.install-body[data-body="' + tab.dataset.tab + '"]');
            if (target) target.classList.add('active');
        });
    });

    const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    if (isIOS) {
        const iosTab = document.querySelector('.install-tab[data-tab="ios"]');
        if (iosTab) iosTab.click();
    }
})();

// ---------- Password visibility -----------------------------------
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    if (!toggleBtn || !passwordInput) return;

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
