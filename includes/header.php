<?php
/**
 * Shared layout header for admin/operator screens.
 * Variables expected from the including page:
 *   $pageTitle   (string)               - shown in <title> and (optionally) topbar
 *   $activeNav   (string)                - one of: home, events, people, reports, more, scan
 *   $showBack    (bool)                  - show a back chevron instead of the brand mark
 *   $backUrl     (string, optional)      - where the back chevron goes
 *   $topbarTitle (string, optional)      - overrides $pageTitle in the topbar itself
 */
require_once __DIR__ . '/icons.php';
$pageTitle   = $pageTitle   ?? APP_NAME;
$activeNav   = $activeNav   ?? '';
$showBack    = $showBack    ?? false;
$backUrl     = $backUrl     ?? 'javascript:history.back()';
$topbarTitle = $topbarTitle ?? $pageTitle;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
<!-- Every page rendered through this header is behind auth. Keep search
     engines out — only /login.php should ever be indexed. -->
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= baseUrl('assets/css/style.css') ?>">

<!-- PWA / add-to-homescreen -->
<link rel="manifest" href="<?= baseUrl('manifest.json') ?>">
<meta name="theme-color" content="#10121a">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= e(APP_NAME) ?>">
<link rel="apple-touch-icon" href="<?= baseUrl('assets/img/q-vallo.png') ?>">
<script>
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(<?= json_encode(baseUrl('assets/js/sw.js')) ?>).catch(function(){});
    });
  }
</script>
</head>
<body>
<div class="app-shell">
  <div class="topbar">
    <?php if ($showBack): ?>
      <a class="back-btn" href="<?= $backUrl ?>"><?= icon('chevron-left') ?></a>
    <?php else: ?>
      <div class="brand-mark">
        <img src="<?= baseUrl('assets/img/q-vallo.png') ?>" alt="<?= e(APP_NAME) ?>">
      </div>
    <?php endif; ?>
    <div class="topbar-title"><?= e($topbarTitle) ?></div>
    <div class="topbar-spacer"></div>
    <?php if (isLoggedIn()): ?>
      <div class="topbar-user">
        <b><?= e(currentUserName()) ?></b>
        <span><?= isSuperAdmin() ? 'Super admin' : (isAdmin() ? 'Admin' : 'Operator') ?></span>
      </div>
    <?php endif; ?>
  </div>
  <div class="page">
