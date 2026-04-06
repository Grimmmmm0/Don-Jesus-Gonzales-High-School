/* RFID Attendance System — Main JS */

// ── Page transition overlay
(function () {
  var overlay = document.createElement('div');
  overlay.id = 'page-transition-overlay';
  overlay.style.cssText = [
    'position:fixed',
    'inset:0',
    'z-index:99999',
    'background:#ffffff',
    'opacity:1',
    'pointer-events:none',
    'transition:opacity 0.3s ease'
  ].join(';');
  document.body.appendChild(overlay);

  // Fade the overlay away on page load
  requestAnimationFrame(function () {
    requestAnimationFrame(function () {
      overlay.style.opacity = '0';
    });
  });

  // On any internal link click: fade to white then navigate
  document.addEventListener('click', function (e) {
    var link = e.target.closest('a[href]');
    if (!link) return;

    var href = link.getAttribute('href');
    if (
      !href ||
      href === '#' ||
      href.startsWith('#') ||
      href.startsWith('javascript') ||
      href.startsWith('mailto') ||
      link.target === '_blank'
    ) return;

    // Allow external links to pass through
    if (href.startsWith('http') && href.indexOf(window.location.hostname) === -1) return;

    e.preventDefault();

    overlay.style.transition = 'opacity 0.25s ease';
    overlay.style.opacity = '1';
    overlay.style.pointerEvents = 'all';

    setTimeout(function () {
      window.location.href = href;
    }, 260);
  });

  // Form submits: brief white flash
  document.addEventListener('submit', function () {
    overlay.style.transition = 'opacity 0.2s ease';
    overlay.style.opacity = '0.85';
    overlay.style.pointerEvents = 'all';
  });
})();

// ── Ripple effect
(function () {
  var style = document.createElement('style');
  style.textContent = [
    '.ripple-host { position:relative !important; overflow:hidden !important; }',
    '.ripple-wave {',
    '  position:absolute; border-radius:50%;',
    '  background:rgba(37,99,235,0.20);',
    '  transform:scale(0); opacity:1;',
    '  pointer-events:none;',
    '  animation:rippleGrow 0.6s ease-out forwards;',
    '}',
    '@keyframes rippleGrow { to { transform:scale(4.5); opacity:0; } }'
  ].join('');
  document.head.appendChild(style);

  function spawnRipple(e) {
    var el = e.currentTarget;
    el.classList.add('ripple-host');

    var rect = el.getBoundingClientRect();
    var size = Math.max(rect.width, rect.height) * 2;
    var x = (e.clientX - rect.left) - size / 2;
    var y = (e.clientY - rect.top) - size / 2;

    var wave = document.createElement('span');
    wave.className = 'ripple-wave';
    wave.style.cssText = 'width:' + size + 'px;height:' + size + 'px;left:' + x + 'px;top:' + y + 'px;';
    el.appendChild(wave);

    setTimeout(function () { wave.parentNode && wave.parentNode.removeChild(wave); }, 650);
  }

  var RIPPLE_SELECTOR = '.btn, .sidebar-nav li a, .pagination a, .stat-card, .nexus-btn-login, .nexus-btn-apply';

  function attachRipples() {
    document.querySelectorAll(RIPPLE_SELECTOR).forEach(function (el) {
      if (el._hasRipple) return;
      el._hasRipple = true;
      el.addEventListener('mousedown', spawnRipple);
    });
  }

  // Run on DOM ready and whenever DOM changes
  attachRipples();
  var mo = new MutationObserver(attachRipples);
  mo.observe(document.body, { childList: true, subtree: true });
})();

// ── Clock update for guard page
function updateClock() {
    var el = document.getElementById('live-clock');
    var dateEl = document.getElementById('live-date');
    if (!el) return;
    var now = new Date();
    el.textContent = now.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
    if (dateEl) {
        dateEl.textContent = now.toLocaleDateString('en-PH', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    }
}
if (document.getElementById('live-clock')) {
    updateClock();
    setInterval(updateClock, 1000);
}

// ── Escape helper (needed by multiple functions below)
function escHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// ── Toast notifications
function showToast(msg, type) {
    type = type || 'success';
    var el = document.createElement('div');
    el.className = 'scan-feedback ' + type;
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(function() { if (el.parentNode) el.parentNode.removeChild(el); }, 2800);
}

// ── Close scan modal (called from inline onclick in HTML)
function closeScanModal() {
    var overlay = document.getElementById('scan-modal-overlay');
    if (overlay) overlay.classList.add('hidden');
    // Refocus RFID input
    var rfidInput = document.getElementById('rfid-input');
    if (rfidInput) rfidInput.focus();
}

// ── Show scan result modal
function showScanModal(data) {
    var BASE_URL = window.BASE_URL || '';
    var overlay = document.getElementById('scan-modal-overlay');
    if (!overlay) return;

    var statusClass = data.status || 'present';

    var photoWrap = document.getElementById('modal-photo-wrap');
    if (photoWrap) photoWrap.className = 'scan-photo-wrap status-' + statusClass;

    var photoEl = document.getElementById('modal-photo');
    if (photoEl) {
        photoEl.src = data.photo_url || (BASE_URL + '/assets/img/default-student.svg');
        photoEl.onerror = function() { this.src = BASE_URL + '/assets/img/default-student.svg'; };
    }

    var nameEl = document.getElementById('modal-name');
    if (nameEl) nameEl.textContent = data.full_name || 'Unknown';

    var secEl = document.getElementById('modal-section');
    if (secEl) secEl.textContent = data.section || 'No Section';

    var statusEl = document.getElementById('modal-status');
    if (statusEl) {
        statusEl.textContent = statusClass.toUpperCase();
        statusEl.className = 'scan-status-display ' + statusClass;
    }

    var timeEl = document.getElementById('modal-time');
    if (timeEl) timeEl.textContent = 'Scanned at ' + (data.time || '');

    var errEl = document.getElementById('modal-error');
    if (errEl) errEl.textContent = '';

    overlay.classList.remove('hidden');

    // Auto-close after 4 seconds
    clearTimeout(window._modalTimer);
    window._modalTimer = setTimeout(function() { closeScanModal(); }, 4000);
}

// ── Show scan error in modal
function showScanError(msg) {
    var BASE_URL = window.BASE_URL || '';
    var overlay = document.getElementById('scan-modal-overlay');
    if (overlay) {
        var photoWrap = document.getElementById('modal-photo-wrap');
        if (photoWrap) photoWrap.className = 'scan-photo-wrap status-suspended';

        var photoEl = document.getElementById('modal-photo');
        if (photoEl) photoEl.src = BASE_URL + '/assets/img/default-student.svg';

        var nameEl = document.getElementById('modal-name');
        if (nameEl) nameEl.textContent = 'Unknown Card';

        var secEl = document.getElementById('modal-section');
        if (secEl) secEl.textContent = '';

        var statusEl = document.getElementById('modal-status');
        if (statusEl) { statusEl.textContent = 'NOT FOUND'; statusEl.className = 'scan-status-display suspended'; }

        var timeEl = document.getElementById('modal-time');
        if (timeEl) timeEl.textContent = '';

        var errEl = document.getElementById('modal-error');
        if (errEl) errEl.textContent = msg;

        overlay.classList.remove('hidden');
        clearTimeout(window._modalTimer);
        window._modalTimer = setTimeout(closeScanModal, 3000);
    }
    showToast(msg, 'error');
}

// ── Add entry to scan history list
function addToHistory(data) {
    var BASE_URL = window.BASE_URL || '';
    var list = document.getElementById('scan-history-list');
    if (!list) return;

    var emptyEl = list.querySelector('.scan-empty');
    if (emptyEl) emptyEl.remove();

    var li = document.createElement('li');
    li.className = 'scan-history-item';
    var photoUrl = data.photo_url || (BASE_URL + '/assets/img/default-student.svg');
    li.innerHTML =
        '<img src="' + escHtml(photoUrl) + '" alt="" class="scan-history-photo" ' +
             'onerror="this.src=\'' + BASE_URL + '/assets/img/default-student.svg\'">' +
        '<div class="scan-history-info">' +
            '<div class="scan-history-name">' + escHtml(data.full_name || '') + '</div>' +
            '<div class="scan-history-meta">' + escHtml(data.section || 'No section') + ' &middot; ' + escHtml(data.time || '') + '</div>' +
        '</div>' +
        '<span class="scan-history-status ' + escHtml(data.status || '') + '">' +
            escHtml((data.status || '').toUpperCase()) +
        '</span>';
    list.prepend(li);

    // Keep max 20 items
    var items = list.querySelectorAll('.scan-history-item');
    if (items.length > 20) items[items.length - 1].remove();
}

// ── Process RFID scan — send to API
function processRFID(uid) {
    if (!uid || uid.length === 0) return;
    var BASE_URL = window.BASE_URL || '';
    fetch(BASE_URL + '/api/scan.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ rfid_uid: uid })
    })
    .then(function(r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
    })
    .then(function(data) {
        if (data.success) {
            showScanModal(data);
            addToHistory(data);
        } else {
            showScanError(data.error || 'Unknown error');
        }
    })
    .catch(function(err) {
        showScanError('Connection error: ' + err.message);
    });
}

// ── RFID hardware reader input handler
(function() {
    var rfidInput = document.getElementById('rfid-input');
    if (!rfidInput) return;

    var scanPrompt = document.querySelector('.scan-prompt');

    // Keep focus on hidden RFID input, unless manual input is active
    function keepFocus() {
        var manualInput = document.getElementById('manual-rfid');
        if (manualInput && document.activeElement === manualInput) return;
        rfidInput.focus();
    }
    keepFocus();
    document.addEventListener('click', function(e) {
        if (e.target && (e.target.id === 'manual-rfid' || e.target.tagName === 'BUTTON' || e.target.tagName === 'A')) return;
        keepFocus();
    });

    rfidInput.addEventListener('input', function() {
        if (scanPrompt) scanPrompt.classList.add('scanning');
        clearTimeout(rfidInput._bufferTimer);
        rfidInput._bufferTimer = setTimeout(function() {
            if (scanPrompt) scanPrompt.classList.remove('scanning');
        }, 2000);
    });

    rfidInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            var uid = rfidInput.value.trim();
            if (uid.length > 0) {
                processRFID(uid);
            }
            rfidInput.value = '';
            if (scanPrompt) scanPrompt.classList.remove('scanning');
        }
    });
})();

// ── Generic modal helpers
function openModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove('hidden');
}
function closeModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.add('hidden');
}

// ── Delete confirmation
document.addEventListener('click', function(e) {
    var btn = e.target.closest('[data-confirm]');
    if (btn) {
        e.preventDefault();
        var msg = btn.getAttribute('data-confirm') || 'Are you sure?';
        if (confirm(msg)) {
            var href = btn.getAttribute('href') || btn.getAttribute('data-href');
            if (href) window.location.href = href;
            else if (btn.form) btn.form.submit();
        }
    }
});

// ── Photo preview
var photoInput = document.getElementById('photo-file');
var photoPreview = document.getElementById('photo-preview');
if (photoInput && photoPreview) {
    photoInput.addEventListener('change', function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) { photoPreview.src = e.target.result; };
            reader.readAsDataURL(file);
        }
    });
}

// ── Auto-dismiss alerts
document.querySelectorAll('.alert[data-auto-dismiss]').forEach(function(el) {
    setTimeout(function() { if (el.parentNode) el.parentNode.removeChild(el); }, 4000);
});

// ── Table search filter
var tableSearch = document.getElementById('table-search');
if (tableSearch) {
    tableSearch.addEventListener('input', function() {
        var q = this.value.toLowerCase();
        document.querySelectorAll('tbody tr').forEach(function(row) {
            row.style.display = row.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
        });
    });
}
