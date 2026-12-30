(function () {
  'use strict';

  // Theme switch: light by default. The visitor can switch to dark and the choice is saved.
  var root = document.documentElement;
  var themeBtn = document.querySelector('[data-theme-toggle]');

  function currentTheme() {
    return root.dataset.theme === 'dark' ? 'dark' : 'light';
  }
  function syncThemeButton() {
    if (!themeBtn) return;
    var dark = currentTheme() === 'dark';
    themeBtn.textContent = dark ? 'Light mode' : 'Dark mode';
    themeBtn.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    themeBtn.setAttribute('aria-pressed', dark ? 'true' : 'false');
  }
  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      var next = currentTheme() === 'dark' ? 'light' : 'dark';
      root.dataset.theme = next;
      try { localStorage.setItem('hobort-theme', next); } catch (e) {}
      syncThemeButton();
    });
    syncThemeButton();
  }

  // Mobile hamburger menu.
  var menuBtn = document.querySelector('[data-menu-toggle]');
  var menuPanel = document.getElementById('primary-nav');
  if (menuBtn && menuPanel) {
    var menuLabel = menuBtn.querySelector('.menu-label');
    var setMenu = function (open) {
      menuPanel.classList.toggle('is-open', open);
      menuBtn.classList.toggle('is-open', open);
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (menuLabel) menuLabel.textContent = open ? 'Close' : 'Menu';
    };
    menuBtn.addEventListener('click', function () {
      setMenu(!menuPanel.classList.contains('is-open'));
    });
    menuPanel.addEventListener('click', function (event) {
      if (event.target.closest('a')) setMenu(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && menuPanel.classList.contains('is-open')) {
        setMenu(false);
        menuBtn.focus();
      }
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth > 860 && menuPanel.classList.contains('is-open')) setMenu(false);
    });
  }

  // Rotating home headline. The first phrase stays in the HTML when JavaScript is off.
  var rotator = document.querySelector('[data-hero-rotator]');
  if (rotator) {
    var phrases = Array.prototype.slice.call(rotator.querySelectorAll('.hero-phrase'));
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (phrases.length > 1 && !reduceMotion) {
      var phraseIndex = 0;
      var swapping = false;
      setInterval(function () {
        if (document.hidden || swapping) return;
        swapping = true;
        var current = phrases[phraseIndex];
        current.classList.remove('is-active');
        current.setAttribute('aria-hidden', 'true');
        setTimeout(function () {
          phraseIndex = (phraseIndex + 1) % phrases.length;
          var next = phrases[phraseIndex];
          next.classList.add('is-active');
          next.removeAttribute('aria-hidden');
          setTimeout(function () { swapping = false; }, 420);
        }, 360);
      }, 5200);
    }
  }

  // Countdowns. The server shows a readable date if JavaScript is off.
  function pad(value) { return String(value).padStart(2, '0'); }
  function tick() {
    document.querySelectorAll('[data-countdown]').forEach(function (box) {
      var deadline = new Date(box.dataset.deadline).getTime();
      if (isNaN(deadline)) return;
      var diff = Math.max(0, deadline - Date.now());
      var passed = deadline <= Date.now();
      var values = {
        days: Math.floor(diff / 86400000),
        hours: Math.floor((diff % 86400000) / 3600000),
        minutes: Math.floor((diff % 3600000) / 60000),
        seconds: Math.floor((diff % 60000) / 1000)
      };
      box.querySelectorAll('[data-unit]').forEach(function (unit) {
        unit.textContent = pad(values[unit.dataset.unit] || 0);
      });
      var live = box.querySelector('[data-countdown-live]');
      var closed = box.querySelector('[data-countdown-passed]');
      if (live) live.hidden = passed;
      if (closed) closed.hidden = !passed;
    });
  }
  tick();
  setInterval(tick, 1000);

  // Payment method panels. Without JavaScript, both panels stay visible and the server checks only the chosen method.
  document.querySelectorAll('[data-payment-form]').forEach(function (form) {
    var panels = form.querySelectorAll('[data-method-panel]');
    var radios = form.querySelectorAll('input[name="method"]');
    function syncPanels() {
      var checked = form.querySelector('input[name="method"]:checked');
      var value = checked ? checked.value : '';
      panels.forEach(function (panel) {
        var active = panel.dataset.methodPanel === value;
        panel.hidden = !active;
        panel.querySelectorAll('input, select').forEach(function (input) { input.disabled = !active; });
      });
    }
    radios.forEach(function (radio) { radio.addEventListener('change', syncPanels); });
    syncPanels();
  });

  // Signature pad: draw with mouse, finger or pen. Typed name is the fallback.
  document.querySelectorAll('[data-signature-canvas]').forEach(function (canvas) {
    var form = canvas.closest('form');
    if (!form) return;
    var hidden = form.querySelector('[data-signature-input]');
    var clear = form.querySelector('[data-signature-clear]');
    var ctx = canvas.getContext('2d');
    if (!ctx || !hidden) return;

    var width = 640;
    var height = 170;
    canvas.width = width;
    canvas.height = height;
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, width, height);
    ctx.strokeStyle = '#14264c';
    ctx.lineWidth = 3;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    var drawing = false;
    var last = null;

    function point(event) {
      var rect = canvas.getBoundingClientRect();
      return {
        x: (event.clientX - rect.left) * (canvas.width / rect.width),
        y: (event.clientY - rect.top) * (canvas.height / rect.height)
      };
    }
    function start(event) {
      drawing = true;
      last = point(event);
      if (canvas.setPointerCapture) { try { canvas.setPointerCapture(event.pointerId); } catch (e) {} }
      event.preventDefault();
    }
    function move(event) {
      if (!drawing) return;
      var next = point(event);
      ctx.beginPath();
      ctx.moveTo(last.x, last.y);
      ctx.lineTo(next.x, next.y);
      ctx.stroke();
      last = next;
      event.preventDefault();
    }
    function stop() {
      if (!drawing) return;
      drawing = false;
      hidden.value = canvas.toDataURL('image/png');
    }

    canvas.addEventListener('pointerdown', start);
    canvas.addEventListener('pointermove', move);
    canvas.addEventListener('pointerup', stop);
    canvas.addEventListener('pointercancel', stop);
    canvas.addEventListener('pointerleave', stop);

    if (clear) {
      clear.addEventListener('click', function () {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);
        hidden.value = '';
      });
    }
  });

  // Support chat: send and poll without reloading. Works as a normal form without JavaScript.
  document.querySelectorAll('[data-chat-shell]').forEach(function (shell) {
    var log = shell.querySelector('[data-chat-log]');
    var form = shell.querySelector('[data-chat-form]');
    var connection = shell.querySelector('[data-chat-connection]');
    var status = shell.querySelector('[data-chat-status]');
    if (!log || !form) return;

    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var token = tokenMeta ? tokenMeta.content : '';
    var messagesUrl = shell.dataset.messagesUrl;

    function scrollToEnd() { log.scrollTop = log.scrollHeight; }

    function render(payload) {
      if (!payload || !Array.isArray(payload.messages)) return;
      log.innerHTML = '';
      if (payload.messages.length === 0) {
        var empty = document.createElement('p');
        empty.className = 'chat-empty';
        empty.textContent = 'Send a message to start. You can ask about a tracking number.';
        log.appendChild(empty);
      }
      payload.messages.forEach(function (message) {
        var wrap = document.createElement('div');
        var kind = (message.sender_type === 'customer' || message.sender_type === 'guest') ? 'customer'
          : (message.sender_type === 'staff' ? 'staff' : 'system');
        wrap.className = 'bubble bubble-' + kind;
        var meta = document.createElement('span');
        meta.className = 'bubble-meta';
        meta.textContent = message.sender_label + ' · ' + message.time;
        var body = document.createElement('p');
        body.textContent = message.body;
        wrap.appendChild(meta);
        wrap.appendChild(body);
        log.appendChild(wrap);
      });
      if (status && payload.status_label) status.textContent = 'Chat status: ' + payload.status_label;
      scrollToEnd();
    }

    if (connection) connection.textContent = '';
    scrollToEnd();

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var body = form.querySelector('textarea[name="body"]');
      if (!body || !body.value.trim()) return;
      var button = form.querySelector('button[type="submit"]');
      if (button) button.disabled = true;
      fetch(form.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
        body: new FormData(form),
        credentials: 'same-origin'
      }).then(function (response) {
        if (!response.ok) throw new Error('send failed');
        return response.json();
      }).then(function (payload) {
        render(payload);
        body.value = '';
        if (connection) connection.textContent = '';
      }).catch(function () {
        if (connection) connection.textContent = 'The message did not send. Check your connection and try again.';
      }).finally(function () {
        if (button) button.disabled = false;
        body.focus();
      });
    });

    if (messagesUrl) {
      setInterval(function () {
        if (document.hidden) return;
        fetch(messagesUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
          .then(function (response) { return response.ok ? response.json() : null; })
          .then(function (payload) {
            if (!payload) return;
            render(payload);
            if (connection) connection.textContent = '';
          }).catch(function () {
            if (connection) connection.textContent = 'Connection is slow. New replies may take a moment to show.';
          });
      }, 5000);
    }
  });
})();
