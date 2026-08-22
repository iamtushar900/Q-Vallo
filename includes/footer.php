  <?php if (empty($skipPageClose)): ?></div><?php endif; /* closes .page, unless the page already closed it for a full-bleed layout */ ?>

  <?php if (isLoggedIn() && empty($hideNav)): ?>
  <div class="bottom-nav">
    <?php if (isAdmin()): ?>
      <a href="<?= baseUrl('admin/dashboard.php') ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">
        <?= icon('home') ?><span>Home</span>
      </a>
      <a href="<?= baseUrl('admin/events.php') ?>" class="<?= $activeNav === 'events' ? 'active' : '' ?>">
        <?= icon('calendar') ?><span>Events</span>
      </a>
      <a href="<?= baseUrl('scan.php') ?>" class="scan-fab-wrap">
        <span class="scan-fab"><?= icon('scan') ?></span>
      </a>
      <a href="<?= baseUrl('admin/reports.php') ?>" class="<?= $activeNav === 'reports' ? 'active' : '' ?>">
        <?= icon('chart') ?><span>Reports</span>
      </a>
      <a href="<?= baseUrl('admin/more.php') ?>" class="<?= $activeNav === 'more' ? 'active' : '' ?>">
        <?= icon('more') ?><span>More</span>
      </a>
    <?php else: ?>
      <a href="<?= baseUrl('scan.php') ?>" class="<?= $activeNav === 'scan' ? 'active' : '' ?>">
        <?= icon('scan') ?><span>Scan</span>
      </a>
      <a href="<?= baseUrl('logout.php') ?>">
        <?= icon('logout') ?><span>Logout</span>
      </a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div><?php /* closes .app-shell */ ?>
<script src="<?= baseUrl('assets/js/app.js') ?>"></script>
</body>
</html>
