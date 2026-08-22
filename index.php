<?php
/**
 * Public marketing / landing page.
 * Anyone opening the site's root lands here. Sign-in is one tap away in
 * the top-right (and in every CTA button). Already-signed-in users see
 * a "Go to dashboard" button instead of "Sign in".
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/hits.php';

// Count this visit (same counter the login page uses).
recordLoginHit();

$loggedIn = isLoggedIn();
$isAdminU = $loggedIn && isAdmin();
$primaryHref = $loggedIn ? ($isAdminU ? 'admin/dashboard.php' : 'scan.php') : 'login.php';
$primaryText = $loggedIn ? 'Go to dashboard' : 'Sign in';

// Absolute URLs for canonical / OG.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
       || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$canonical = $scheme . '://' . $host . baseUrl('');
$ogImage   = $scheme . '://' . $host . baseUrl('assets/img/q-vallo.png');

$contactEmail = 'tusharmwork40@gmail.com';
$linkedinUrl  = 'https://www.linkedin.com/in/tushar-ranjan-mallick-aaa486270';
$githubUrl    = 'https://github.com/iamtushar900';
$locationUrl  = 'https://www.google.com/maps/place/Bhubaneswar,+Odisha,+India';
$locationName = 'Bhubaneswar, India';

$metaDesc = 'Q-Vallo is a smartphone-first check-in and meal validation platform for events. Scan attendee QR passes at the gate to prevent duplicate entries and repeat meal servings, run any event size, and get live attendance reports — all from a phone with a camera.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Q-Vallo — QR check-in &amp; meal validation for events, from any smartphone</title>

<!-- SEO -->
<meta name="description" content="<?= e($metaDesc) ?>">
<meta name="keywords" content="event check-in, QR attendance, meal validation, gate scanner, event management, smartphone check-in, food coupon scanner, wedding attendance, conference check-in, Q-Vallo">
<meta name="author" content="Tushar Ranjan Mallick">
<link rel="canonical" href="<?= e($canonical) ?>">

<meta property="og:type" content="website">
<meta property="og:site_name" content="Q-Vallo">
<meta property="og:title" content="Q-Vallo — QR check-in &amp; meal validation for events">
<meta property="og:description" content="<?= e($metaDesc) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:locale" content="en_US">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Q-Vallo — QR check-in &amp; meal validation for events">
<meta name="twitter:description" content="<?= e($metaDesc) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebApplication",
  "name": "Q-Vallo",
  "description": <?= json_encode($metaDesc) ?>,
  "url": <?= json_encode($canonical) ?>,
  "applicationCategory": "BusinessApplication",
  "operatingSystem": "Any (Web)",
  "offers": { "@type": "Offer", "price": "0", "priceCurrency": "USD" },
  "author": {
    "@type": "Person",
    "name": "Tushar Ranjan Mallick",
    "url": <?= json_encode($linkedinUrl) ?>,
    "email": <?= json_encode($contactEmail) ?>
  }
}
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">

<link rel="manifest" href="<?= baseUrl('manifest.json') ?>">
<meta name="theme-color" content="#10121a">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= e(APP_NAME) ?>">
<link rel="apple-touch-icon" href="<?= baseUrl('assets/img/q-vallo.png') ?>">

<style>
/* =============================================================
   Home page — full-width, uses the same brass/dark palette as
   the app shell but drops the 480px mobile cap so it works on
   desktop / tablet / phone.
   ============================================================= */
:root {
  --bg:            #10121a;
  --bg-elevated:   #15171f;
  --surface:       #1c1f2b;
  --surface-2:     #242838;
  --border:        #2d3142;
  --border-soft:   #262a38;

  --text:          #eef0f6;
  --text-dim:      #9aa1b8;
  --text-faint:    #656b80;

  --brass:         #cda238;
  --brass-soft:    #e6c467;
  --brass-bg:      rgba(205,162,56,.13);
  --brass-glow:    rgba(205,162,56,.25);

  --radius-lg: 22px;
  --radius-md: 14px;
  --radius-sm: 9px;

  --font-display: 'Sora', sans-serif;
  --font-body:    'Inter', sans-serif;

  --container: 1120px;
}
*,*::before,*::after { box-sizing: border-box; }
html { scroll-behavior: smooth; }
body {
  margin: 0;
  font-family: var(--font-body);
  color: var(--text);
  background: #0a0c12;
  -webkit-font-smoothing: antialiased;
  line-height: 1.55;
}
h1,h2,h3,h4 { font-family: var(--font-display); margin: 0; letter-spacing: .2px; }
p  { margin: 0; }
a  { color: inherit; text-decoration: none; }
img { max-width: 100%; display: block; }

.container {
  max-width: var(--container);
  margin: 0 auto;
  padding: 0 22px;
}
.eyebrow {
  display: inline-block;
  color: var(--brass-soft);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1.5px;
  text-transform: uppercase;
  margin-bottom: 12px;
  padding: 4px 10px;
  background: var(--brass-bg);
  border-radius: 999px;
}

/* ---------- Buttons -------------------------------------------- */
.btn {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 11px 18px;
  border-radius: var(--radius-sm);
  font-family: var(--font-body);
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
  border: 1px solid transparent;
  transition: transform .15s ease, background .15s ease, border-color .15s ease;
  text-decoration: none;
  white-space: nowrap;
}
.btn:hover { transform: translateY(-1px); }
.btn-primary { background: var(--brass); color: #1a1400; border-color: var(--brass-soft); }
.btn-primary:hover { background: var(--brass-soft); }
.btn-outline { background: transparent; color: var(--text); border-color: var(--border); }
.btn-outline:hover { border-color: var(--brass-soft); color: var(--brass-soft); }
.btn-lg { padding: 14px 22px; font-size: 15px; }

/* ---------- Nav ------------------------------------------------- */
.site-nav {
  position: sticky; top: 0; z-index: 40;
  background: rgba(10,12,18,.75);
  backdrop-filter: saturate(180%) blur(12px);
  -webkit-backdrop-filter: saturate(180%) blur(12px);
  border-bottom: 1px solid var(--border-soft);
}
.nav-inner {
  height: 64px;
  display: flex; align-items: center; gap: 18px;
}
.nav-brand {
  display: flex; align-items: center; gap: 10px;
  font-family: var(--font-display);
  font-weight: 800;
  font-size: 17px;
}
.nav-brand img { height: 34px; width: auto; }
.nav-links {
  display: flex; align-items: center; gap: 22px;
  margin-left: auto;
  font-size: 13.5px;
  color: var(--text-dim);
}
.nav-links a:hover { color: var(--brass-soft); }
.nav-cta { margin-left: 8px; }
@media (max-width: 700px) {
  .nav-links a:not(.btn) { display: none; }
  .nav-links { gap: 0; }
}

/* ---------- Hero ---------------------------------------------- */
.hero {
  position: relative;
  padding: 72px 0 96px;
  overflow: hidden;
}
.hero::before {
  content: '';
  position: absolute; inset: 0;
  background:
    radial-gradient(650px 300px at 15% 0%, var(--brass-glow), transparent 60%),
    radial-gradient(600px 400px at 90% 40%, rgba(50,80,150,.20), transparent 60%);
  pointer-events: none;
}
.hero-grid {
  position: relative;
  display: grid;
  grid-template-columns: 1.15fr .85fr;
  gap: 60px;
  align-items: center;
}
.hero h1 {
  font-size: clamp(30px, 4.4vw, 52px);
  font-weight: 800;
  line-height: 1.08;
  letter-spacing: -.5px;
  margin-bottom: 18px;
}
.hero h1 .brass { color: var(--brass-soft); }
.hero-sub {
  font-size: 16.5px;
  color: var(--text-dim);
  max-width: 560px;
  margin-bottom: 26px;
}
.hero-cta { display: flex; gap: 12px; flex-wrap: wrap; }
.hero-notes {
  margin-top: 22px;
  display: flex; flex-wrap: wrap; gap: 16px;
  font-size: 12.5px; color: var(--text-faint);
}
.hero-notes span { display: inline-flex; align-items: center; gap: 6px; }
.hero-notes .dot { width: 6px; height: 6px; border-radius: 50%; background: var(--brass); }

/* Phone-frame mock on the right */
.phone-frame {
  width: 300px;
  height: 600px;
  margin: 0 auto;
  border: 12px solid #1a1c26;
  border-radius: 44px;
  background: var(--bg);
  box-shadow: 0 30px 80px rgba(0,0,0,.55), inset 0 0 0 1px #2a2e40;
  overflow: hidden;
  position: relative;
}
.phone-frame::before {
  content: '';
  position: absolute; top: 0; left: 50%; transform: translateX(-50%);
  width: 110px; height: 22px; background: #1a1c26;
  border-radius: 0 0 12px 12px;
  z-index: 3;
}
.phone-screen {
  position: absolute; inset: 0;
  display: flex; flex-direction: column;
  padding: 42px 18px 18px;
}
.phone-live {
  display: flex; align-items: center; gap: 8px;
  padding: 8px 12px;
  background: var(--bg-elevated); border: 1px solid var(--border);
  border-radius: 12px;
  font-size: 11px; color: var(--text-dim);
}
.phone-live .live-dot {
  width: 8px; height: 8px; border-radius: 50%;
  background: #23b072;
  box-shadow: 0 0 0 4px rgba(35,176,114,.25);
  animation: pulse 1.6s ease-in-out infinite;
}
@keyframes pulse {
  0%,100% { box-shadow: 0 0 0 4px rgba(35,176,114,.25); }
  50%     { box-shadow: 0 0 0 8px rgba(35,176,114,.05); }
}
.phone-live b { color: var(--text); font-weight: 700; margin-right: 4px; font-size: 12px; display:block; }
.phone-scan {
  margin: 14px 0 12px;
  flex: 1;
  border-radius: 14px;
  background:
    linear-gradient(135deg, rgba(205,162,56,.06), transparent 50%),
    #0e1017;
  border: 1px solid var(--border);
  position: relative;
  overflow: hidden;
}
.phone-scan::before, .phone-scan::after {
  content: ''; position: absolute; width: 26px; height: 26px;
  border: 2px solid var(--brass-soft);
}
.phone-scan::before { top: 24px; left: 24px; border-right: 0; border-bottom: 0; border-radius: 6px 0 0 0; }
.phone-scan::after  { bottom: 24px; right: 24px; border-left: 0; border-top: 0; border-radius: 0 0 6px 0; }
.phone-scan .corner-tr, .phone-scan .corner-bl {
  position: absolute; width: 26px; height: 26px; border: 2px solid var(--brass-soft);
}
.phone-scan .corner-tr { top: 24px; right: 24px; border-left: 0; border-bottom: 0; border-radius: 0 6px 0 0; }
.phone-scan .corner-bl { bottom: 24px; left: 24px; border-right: 0; border-top: 0; border-radius: 0 0 0 6px; }
.phone-scan .laser {
  position: absolute; left: 24px; right: 24px; top: 50%;
  height: 2px; background: linear-gradient(90deg, transparent, var(--brass), transparent);
  animation: laser 2.4s ease-in-out infinite;
}
@keyframes laser {
  0%,100% { transform: translateY(-80px); opacity: 0; }
  20%     { opacity: 1; }
  50%     { transform: translateY(80px); opacity: 1; }
  80%     { opacity: 1; }
}
.phone-scan .qr {
  position: absolute; inset: 60px; margin: auto;
  width: 130px; height: 130px;
  background:
    linear-gradient(90deg, #fff 0 8%, transparent 8% 12%, #fff 12% 20%, transparent 20% 26%, #fff 26% 40%, transparent 40% 46%, #fff 46% 58%, transparent 58% 64%, #fff 64% 76%, transparent 76% 82%, #fff 82% 100%),
    linear-gradient(#fff, #fff);
  background-size: 100% 12%, 100% 100%;
  background-repeat: repeat, no-repeat;
  opacity: .18;
  border-radius: 8px;
}
.phone-hint {
  text-align: center;
  font-size: 10px; color: var(--text-faint);
  letter-spacing: 1.5px;
  margin-top: 6px;
}
.phone-fab {
  position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%);
  width: 56px; height: 56px;
  background: linear-gradient(135deg, var(--brass), var(--brass-soft));
  border-radius: 50%;
  box-shadow: 0 10px 30px var(--brass-glow);
  display: flex; align-items: center; justify-content: center;
  color: #1a1400;
}

@media (max-width: 900px) {
  .hero { padding: 44px 0 60px; }
  .hero-grid { grid-template-columns: 1fr; gap: 32px; }
  .phone-frame { width: 260px; height: 520px; }
}

/* ---------- Sections ---------------------------------------- */
section.pad { padding: 88px 0; position: relative; }
section.alt { background: var(--bg-elevated); border-top: 1px solid var(--border-soft); border-bottom: 1px solid var(--border-soft); }
.section-head { max-width: 640px; margin: 0 auto 46px; text-align: center; }
.section-head h2 {
  font-size: clamp(24px, 3.2vw, 34px);
  font-weight: 700;
  letter-spacing: -.3px;
  margin-bottom: 12px;
}
.section-head p { color: var(--text-dim); font-size: 15.5px; }

/* Feature grid */
.feature-grid { display: grid; gap: 18px; grid-template-columns: repeat(3, 1fr); }
.feature-card {
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 24px 22px;
  transition: border-color .2s, transform .2s;
}
.feature-card:hover { border-color: var(--brass); transform: translateY(-3px); }
.feature-card .icon-box {
  width: 44px; height: 44px; border-radius: 12px;
  background: var(--brass-bg); color: var(--brass-soft);
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 16px;
}
.feature-card .icon-box svg { width: 22px; height: 22px; }
.feature-card h3 { font-size: 17px; margin-bottom: 6px; font-weight: 700; }
.feature-card p  { font-size: 13.5px; color: var(--text-dim); line-height: 1.6; }
@media (max-width: 900px) { .feature-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 560px) { .feature-grid { grid-template-columns: 1fr; } }

/* Use cases */
.usecases { display: grid; gap: 14px; grid-template-columns: repeat(4, 1fr); }
.usecase {
  background: var(--surface);
  border: 1px solid var(--border-soft);
  border-radius: var(--radius-md);
  padding: 18px;
  text-align: center;
  font-size: 13.5px;
}
.usecase b { display: block; font-family: var(--font-display); font-size: 15px; margin-bottom: 4px; color: var(--text); }
.usecase span { color: var(--text-dim); font-size: 12.5px; }
@media (max-width: 800px) { .usecases { grid-template-columns: repeat(2, 1fr); } }

/* Steps */
.steps { display: grid; gap: 20px; grid-template-columns: repeat(4, 1fr); counter-reset: step; }
.step {
  background: var(--bg-elevated);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  padding: 22px 18px;
  position: relative;
}
.step::before {
  counter-increment: step;
  content: counter(step);
  position: absolute; top: 12px; right: 14px;
  font-family: var(--font-display); font-weight: 800;
  color: var(--brass); opacity: .5; font-size: 24px;
}
.step b { display: block; font-family: var(--font-display); font-size: 15px; margin-bottom: 6px; }
.step p { font-size: 12.5px; color: var(--text-dim); }
@media (max-width: 900px) { .steps { grid-template-columns: repeat(2, 1fr); } }

/* CTA banners */
.cta-banner {
  background:
    radial-gradient(400px 200px at 20% 50%, var(--brass-glow), transparent 60%),
    var(--bg-elevated);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 32px 28px;
  display: flex; align-items: center; justify-content: space-between; gap: 24px;
  flex-wrap: wrap;
}
.cta-banner h3 { font-size: 20px; margin-bottom: 4px; }
.cta-banner p  { color: var(--text-dim); font-size: 13.5px; max-width: 540px; }
.cta-banner .btn-row { display: flex; gap: 10px; flex-wrap: wrap; }

/* Developer section */
.dev-wrap {
  background: linear-gradient(180deg, var(--bg-elevated), var(--bg));
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 36px;
  display: grid;
  grid-template-columns: 220px 1fr;
  gap: 32px;
  align-items: center;
}
.dev-photo {
  position: relative;
  width: 220px; height: 220px; margin: 0 auto;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--brass-bg), var(--surface));
  border: 3px solid var(--brass);
  overflow: hidden;
  display: flex; align-items: center; justify-content: center;
  box-shadow: 0 20px 50px rgba(0,0,0,.4);
}
.dev-photo .fallback {
  font-family: var(--font-display);
  font-weight: 800;
  font-size: 78px;
  color: var(--brass-soft);
  letter-spacing: 1px;
}
.dev-photo img {
  position: absolute; inset: 0;
  width: 100%; height: 100%; object-fit: cover;
}
.dev-info h3 { font-size: 24px; margin-bottom: 2px; }
.dev-info .role { color: var(--brass-soft); font-size: 13px; font-weight: 600; margin-bottom: 14px; letter-spacing: .3px; }
.dev-info .caption {
  color: var(--text-dim);
  font-size: 14.5px;
  line-height: 1.65;
  margin-bottom: 20px;
  max-width: 640px;
}
.dev-links { display: flex; flex-wrap: wrap; gap: 10px; }
.dev-link {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 10px 14px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  font-size: 13px;
  color: var(--text);
  transition: border-color .2s, color .2s;
}
.dev-link:hover { border-color: var(--brass-soft); color: var(--brass-soft); }
.dev-link svg { width: 16px; height: 16px; }
@media (max-width: 800px) {
  .dev-wrap { grid-template-columns: 1fr; text-align: center; padding: 28px 20px; }
  .dev-info .caption { margin-left: auto; margin-right: auto; }
  .dev-links { justify-content: center; }
}

/* Footer */
.site-footer {
  border-top: 1px solid var(--border-soft);
  padding: 32px 0;
  text-align: center;
  font-size: 12.5px;
  color: var(--text-faint);
}
.site-footer a { color: var(--brass-soft); }
.site-footer .row1 { margin-bottom: 6px; color: var(--text-dim); }

/* Intro video overlay */
.intro-overlay {
  position: fixed; inset: 0; z-index: 999;
  background: #000;
  display: none;
  align-items: center; justify-content: center;
}
.intro-overlay.on { display: flex; }
.intro-overlay video { max-width: 100%; max-height: 100%; object-fit: contain; }
</style>
</head>
<body>

<!-- Intro video overlay -->
<div class="intro-overlay" id="intro-overlay" aria-hidden="true">
  <video id="intro-video" muted playsinline preload="auto">
    <source src="<?= baseUrl('assets/q-vallo-intro.mp4') ?>" type="video/mp4">
  </video>
</div>

<!-- Nav -->
<header class="site-nav">
  <div class="container nav-inner">
    <a href="<?= baseUrl('') ?>" class="nav-brand">
      <img src="<?= baseUrl('assets/img/q-vallo.png') ?>" alt="Q-Vallo">
      <span><?= e(APP_NAME) ?></span>
    </a>
    <nav class="nav-links">
      <a href="#features">Features</a>
      <a href="#use-cases">Use cases</a>
      <a href="#how">How it works</a>
      <a href="#developer">Developer</a>
      <a class="btn btn-primary nav-cta" href="<?= baseUrl($primaryHref) ?>"><?= e($primaryText) ?></a>
    </nav>
  </div>
</header>

<!-- Hero -->
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="eyebrow">EVENT · GATE · MEALS</span>
      <h1>Scan a QR pass at the gate. <span class="brass">Done.</span></h1>
      <p class="hero-sub">
        Q-Vallo turns any smartphone with a camera into an event check-in and meal-serving desk.
        No hardware, no queues, no double servings. Run a wedding, a college fest, or a corporate
        offsite — all from the palm of your hand.
      </p>
      <div class="hero-cta">
        <a class="btn btn-primary btn-lg" href="<?= baseUrl($primaryHref) ?>"><?= e($primaryText) ?> →</a>
        <a class="btn btn-outline btn-lg" href="#features">See what it does</a>
      </div>
      <div class="hero-notes">
        <span><span class="dot"></span>Any phone camera</span>
        <span><span class="dot"></span>Install as an app</span>
        <span><span class="dot"></span>Live reports</span>
      </div>
    </div>

    <div class="hero-visual" aria-hidden="true">
      <div class="phone-frame">
        <div class="phone-screen">
          <div class="phone-live">
            <span class="live-dot"></span>
            <div>
              <b>Annual Fest 2026</b>
              <span>Lunch window · 12:00 – 15:00</span>
            </div>
          </div>
          <div class="phone-scan">
            <div class="corner-tr"></div><div class="corner-bl"></div>
            <div class="qr"></div>
            <div class="laser"></div>
          </div>
          <div class="phone-hint">POINT CAMERA AT ATTENDEE'S QR PASS</div>
          <div class="phone-fab">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="6" width="18" height="12" rx="2"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- What it does -->
<section class="pad alt" id="features">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">What it does</span>
      <h2>Everything the gate desk needs. Nothing it doesn't.</h2>
      <p>Every feature is built for the person actually standing at the door with a phone in one hand and a plate of food in the other.</p>
    </div>
    <div class="feature-grid">
      <div class="feature-card">
        <div class="icon-box">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h5v5H4V4zm11 0h5v5h-5V4zM4 15h5v5H4v-5zm11 3h5m-5-3v5m0-5h2.5"/></svg>
        </div>
        <h3>Scan from any smartphone</h3>
        <p>Point the camera at an attendee's QR pass — that's it. Works on Android, iPhone, tablets, and older phones alike. No hardware to buy or bring.</p>
      </div>
      <div class="feature-card">
        <div class="icon-box">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        </div>
        <h3>Duplicate-proof at the door</h3>
        <p>Every pass can only be used once per meal, per day. Two devices, two door desks — doesn't matter, the same guest can never get two lunches.</p>
      </div>
      <div class="feature-card">
        <div class="icon-box">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        </div>
        <h3>Bulk import &amp; ready-to-print passes</h3>
        <p>Upload a spreadsheet of guests, get a ZIP of QR passes named after each one. Email them, print them, or hand them out at reception.</p>
      </div>
      <div class="feature-card">
        <div class="icon-box">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        </div>
        <h3>Roles that make sense</h3>
        <p>Super-admin creates admins. Each admin only sees the events they run. Scan operators only see events they're assigned to. No one steps on anyone.</p>
      </div>
      <div class="feature-card">
        <div class="icon-box">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2a4 4 0 00-4-4H3m0 0V9a2 2 0 012-2h4a2 2 0 012 2v.01M3 11v6a2 2 0 002 2h4a2 2 0 002-2v-2M13 7h6a2 2 0 012 2v10a2 2 0 01-2 2h-6a2 2 0 01-2-2V9a2 2 0 012-2z"/></svg>
        </div>
        <h3>Installs like a mobile app</h3>
        <p>Add it to your phone's home screen once — opens instantly, full-screen, stays signed in for 30 days so gate staff never see a login prompt at a live event.</p>
      </div>
      <div class="feature-card">
        <div class="icon-box">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        </div>
        <h3>Live tracking &amp; reports</h3>
        <p>Watch check-ins roll in as they happen. Per-session and per-day breakdowns, plus CSV exports for finance, HR, or the venue owner.</p>
      </div>
    </div>
  </div>
</section>

<!-- Use cases -->
<section class="pad" id="use-cases">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Who it's for</span>
      <h2>Built for any event where food or entry matters</h2>
      <p>If your event has a door, a meal counter, or a guest list — Q-Vallo shortens the line.</p>
    </div>
    <div class="usecases">
      <div class="usecase"><b>Weddings</b><span>Buffet control, per-course</span></div>
      <div class="usecase"><b>College fests</b><span>Multi-day, multi-session</span></div>
      <div class="usecase"><b>Conferences</b><span>Badge check + lunch pass in one</span></div>
      <div class="usecase"><b>Corporate offsites</b><span>Head-count &amp; catering</span></div>
      <div class="usecase"><b>Sports leagues</b><span>Player &amp; volunteer meals</span></div>
      <div class="usecase"><b>School camps</b><span>Daily attendance + meals</span></div>
      <div class="usecase"><b>Community meets</b><span>Free food events, no double dip</span></div>
      <div class="usecase"><b>Religious functions</b><span>Prasad / bhandara counting</span></div>
    </div>
  </div>
</section>

<!-- CTA #1 -->
<section class="pad alt">
  <div class="container">
    <div class="cta-banner">
      <div>
        <h3>Want this software for your own event?</h3>
        <p>Q-Vallo is a personal project — happy to spin up a customised deployment for your team's next event, tailored to your gate flow, categories, and reports.</p>
      </div>
      <div class="btn-row">
        <a class="btn btn-primary" href="mailto:<?= e($contactEmail) ?>?subject=Q-Vallo%20for%20my%20event">Contact the developer</a>
        <a class="btn btn-outline" href="<?= baseUrl('login.php') ?>">Try the demo</a>
      </div>
    </div>
  </div>
</section>

<!-- How it works -->
<section class="pad" id="how">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">How it works</span>
      <h2>Four steps. That's the whole thing.</h2>
      <p>From creating an event to scanning your first guest, most setups take under fifteen minutes.</p>
    </div>
    <div class="steps">
      <div class="step">
        <b>Create the event</b>
        <p>Set a name, venue, date range. Add sessions like Breakfast, Lunch, Dinner — each with its own time window.</p>
      </div>
      <div class="step">
        <b>Add attendees</b>
        <p>Type them in one by one, or upload a CSV of hundreds. Every guest gets a unique QR pass instantly.</p>
      </div>
      <div class="step">
        <b>Share the passes</b>
        <p>Download a single ZIP of every pass, print them, email them, or WhatsApp them. No app install needed for guests.</p>
      </div>
      <div class="step">
        <b>Scan at the gate</b>
        <p>Open the app on any phone, point the camera. Green — welcome. Red — already scanned. Simple.</p>
      </div>
    </div>
  </div>
</section>

<!-- CTA #2 -->
<section class="pad alt">
  <div class="container">
    <div class="cta-banner">
      <div>
        <h3>Have a question, or want this as a product?</h3>
        <p>Reach out — whether it's a bug report, an idea, a feature request, or you'd like this software packaged and deployed for your organisation.</p>
      </div>
      <div class="btn-row">
        <a class="btn btn-primary" href="mailto:<?= e($contactEmail) ?>?subject=Q-Vallo%20enquiry">Email the developer</a>
        <a class="btn btn-outline" href="<?= e($linkedinUrl) ?>" target="_blank" rel="noopener">Connect on LinkedIn</a>
      </div>
    </div>
  </div>
</section>

<!-- Developer -->
<section class="pad" id="developer">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">About the developer</span>
      <h2>Built by one person, for real events.</h2>
      <p>Q-Vallo started as a solve for a fest gate mess and grew from there. If you want the same thing for yours, ask.</p>
    </div>

    <div class="dev-wrap">
      <div class="dev-photo">
        <div class="fallback">TR</div>
        <img src="<?= baseUrl('assets/img/developer.jpg') ?>" alt="Tushar Ranjan Mallick" onerror="this.remove();">
      </div>
      <div class="dev-info">
        <h3>Tushar Ranjan Mallick</h3>
        <div class="role">Full-stack developer · Q-Vallo creator</div>
        <p class="caption">
          I build practical software for real-world problems — the kind you can hold in your hand at
          the door of a wedding hall. Q-Vallo is a personal project, actively maintained, and free
          for anyone to try. If you want a customised deployment for your next event, or a
          feature that fits your team, drop me a line — always happy to talk about a good problem.
        </p>
        <div class="dev-links">
          <a class="dev-link" href="mailto:<?= e($contactEmail) ?>?subject=Hello%20from%20Q-Vallo">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            <?= e($contactEmail) ?>
          </a>
          <a class="dev-link" href="<?= e($linkedinUrl) ?>" target="_blank" rel="noopener">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554V14.83c0-1.34-.025-3.065-1.868-3.065-1.868 0-2.155 1.458-2.155 2.965v5.722H9.32V9h3.41v1.561h.05c.474-.898 1.635-1.847 3.365-1.847 3.6 0 4.267 2.37 4.267 5.457v6.281zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.063 2.063 0 112.063 2.065zm1.777 13.019H3.56V9h3.554v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
            LinkedIn
          </a>
          <a class="dev-link" href="<?= e($githubUrl) ?>" target="_blank" rel="noopener">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 0C5.374 0 0 5.373 0 12c0 5.302 3.438 9.8 8.207 11.387.6.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.084-.729.084-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23A11.509 11.509 0 0112 5.803c1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576C20.565 21.796 24 17.3 24 12c0-6.627-5.373-12-12-12z"/></svg>
            GitHub
          </a>
          <a class="dev-link" href="<?= e($locationUrl) ?>" target="_blank" rel="noopener">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <?= e($locationName) ?>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Final CTA -->
<section class="pad alt">
  <div class="container" style="text-align:center;">
    <span class="eyebrow">Ready to try it?</span>
    <h2 style="font-size:clamp(24px,3.2vw,32px);margin-bottom:8px;">Sign in with your admin credentials and start scanning.</h2>
    <p style="color:var(--text-dim);margin-bottom:24px;">Or write in if you'd like a customised deployment for your event.</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
      <a class="btn btn-primary btn-lg" href="<?= baseUrl($primaryHref) ?>"><?= e($primaryText) ?></a>
      <a class="btn btn-outline btn-lg" href="mailto:<?= e($contactEmail) ?>?subject=Q-Vallo%20for%20my%20event">Talk to the developer</a>
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="container">
    <div class="row1">
      © 2026 <?= e(APP_NAME) ?> · A personal project by
      <a href="<?= e($linkedinUrl) ?>" target="_blank" rel="noopener">Tushar Ranjan Mallick</a>
    </div>
    <div>
      Any query? <a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a>
    </div>
  </div>
</footer>

<script>
// ---------- Intro video overlay (once per tab session) --------------
(function () {
    const KEY = 'qv_intro_played_v1';
    const overlay = document.getElementById('intro-overlay');
    const video = document.getElementById('intro-video');
    if (!overlay || !video) return;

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

// ---------- Fire-and-forget country tally --------------------------
window.addEventListener('load', function () {
    setTimeout(function () {
        try { fetch(<?= json_encode(baseUrl('api/hit_geo.php')) ?>, { credentials: 'omit', cache: 'no-store' }); } catch (e) {}
    }, 400);
});

// ---------- Service worker (PWA) -----------------------------------
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register(<?= json_encode(baseUrl('assets/js/sw.js')) ?>).catch(function(){});
    });
}
</script>
</body>
</html>
