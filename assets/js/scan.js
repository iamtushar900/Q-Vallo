(function () {
  'use strict';

  var resultOverlay = document.getElementById('result-overlay');
  var resultModal   = document.getElementById('result-modal');
  var resultIcon    = document.getElementById('result-icon');
  var resultTitle   = document.getElementById('result-title');
  var resultName    = document.getElementById('result-name');
  var resultTags    = document.getElementById('result-tags');
  var resultLastScan = document.getElementById('result-last-scan');
  var scanAgainBtn  = document.getElementById('scan-again-btn');
  var sessionLabel  = document.getElementById('session-label');

  var ICONS = {
    valid:     '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M8 12.3l2.6 2.6L16 9.5"/></svg>',
    duplicate: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M9 9l6 6M15 9l-6 6"/></svg>',
    warning:   '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.7 21 19.5H3z"/><path d="M12 10v4"/></svg>',
    invalid:   '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M6.5 6.5l11 11"/></svg>'
  };

  var busy = false;
  var html5QrCode = null;
  var cameraPaused = false;

  function vibrate(pattern) {
    if (navigator.vibrate) { try { navigator.vibrate(pattern); } catch (e) {} }
  }

  // kind, title, name, tags[], lastScanText (optional - shown as its own highlighted line)
  function showResult(kind, title, name, tags, lastScanText) {
    resultModal.className = 'result-modal state-' + kind;
    resultIcon.innerHTML = ICONS[kind] || ICONS.invalid;
    resultTitle.textContent = title;
    resultName.textContent = name || '';
    resultTags.innerHTML = (tags || []).map(function (t) {
      return '<span class="badge badge-' + t.cls + '">' + t.text + '</span>';
    }).join('');

    if (lastScanText) {
      resultLastScan.innerHTML = lastScanText;
      resultLastScan.style.display = 'block';
    } else {
      resultLastScan.style.display = 'none';
    }

    resultOverlay.classList.add('show');

    if (kind === 'valid') vibrate(60);
    else if (kind === 'duplicate') vibrate([40, 60, 40]);
    else vibrate([80, 60, 80]);

    // freeze the camera frame while the result is on screen - stays up until "Scan next pass"
    if (html5QrCode && !cameraPaused) {
      try { html5QrCode.pause(true); cameraPaused = true; } catch (e) {}
    }
  }

  function hideResult() {
    resultOverlay.classList.remove('show');
    busy = false;
    if (html5QrCode && cameraPaused) {
      try { html5QrCode.resume(); cameraPaused = false; } catch (e) {}
    }
  }

  scanAgainBtn.addEventListener('click', hideResult);

  async function handleScan(decodedText) {
    if (busy) return;
    busy = true;

    try {
      var res = await fetch(window.VALIDATE_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'code=' + encodeURIComponent(decodedText) + '&event_id=' + encodeURIComponent(window.SCAN_EVENT_ID)
      });
      var data = await res.json();

      switch (data.status) {
        case 'valid':
          showResult('valid', 'Valid entry', data.attendee_name, [
            { cls: 'brass', text: data.session_name },
            { cls: 'neutral', text: data.time }
          ]);
          break;
        case 'duplicate':
          showResult('duplicate', 'Already enjoyed your food!', data.attendee_name, [
            { cls: 'brass', text: data.session_name }
          ], 'Last scanned for <b>' + data.session_name + '</b> at <b>' + data.scanned_at + '</b> today');
          break;
        case 'no_session':
          showResult('warning', 'No active session', data.attendee_name || '', [
            { cls: 'warning', text: 'Outside all session windows' }
          ]);
          break;
        case 'invalid':
          showResult('invalid', 'Not valid', data.message, []);
          break;
        default:
          showResult('invalid', 'Something went wrong', data.message || 'Please try again', []);
      }
    } catch (err) {
      showResult('invalid', 'Connection problem', 'Check your network and try again', []);
    }
  }

  function initScanner() {
    html5QrCode = new Html5Qrcode('qr-reader');
    var config = { fps: 12, qrbox: { width: 240, height: 240 }, aspectRatio: 1.0 };

    html5QrCode.start(
      { facingMode: 'environment' },
      config,
      function onScanSuccess(decodedText) {
        handleScan(decodedText);
      },
      function onScanFailure() { /* silent - fires continuously while no QR is in frame */ }
    ).catch(function (err) {
      document.querySelector('.scan-hint').textContent = 'Camera unavailable — check permissions';
    });
  }

  initScanner();

  // keep the session label fresh (a shift can cross from Breakfast into Lunch etc.)
  setInterval(function () {
    fetch(window.SESSION_STATUS_URL).then(function (r) { return r.json(); }).then(function (d) {
      if (sessionLabel && d.label) sessionLabel.textContent = d.label;
    }).catch(function () {});
  }, 30000);
})();