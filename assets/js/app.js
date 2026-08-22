(function () {
  'use strict';

  // Auto-dismiss toast notifications
  document.querySelectorAll('.toast').forEach(function (t) {
    setTimeout(function () {
      t.style.transition = 'opacity .3s ease';
      t.style.opacity = '0';
      setTimeout(function () { t.remove(); }, 300);
    }, 3200);
  });

  // Confirm before any destructive action (cancel event, delete operator, etc.)
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!window.confirm(el.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  // Filter pill row -> submits a hidden form field and reloads with query string
  document.querySelectorAll('.pill[data-filter-url]').forEach(function (p) {
    p.addEventListener('click', function () {
      window.location.href = p.getAttribute('data-filter-url');
    });
  });
})();
