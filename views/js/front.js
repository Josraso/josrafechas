/**
 * Fechas señaladas (josra): efectos de la tienda.
 * Solo se pinta lo que llega en window.josrafechas (efectos activos hoy).
 * Respeta "reducir movimiento" del navegador: sin animaciones que se mueven.
 */
(function () {
  'use strict';

  var C = window.josrafechas;
  if (!C || typeof C !== 'object') {
    return;
  }

  var reduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var T = C.i18n || {};

  function isMobile() {
    return (window.innerWidth || document.documentElement.clientWidth) < 768;
  }

  function ready(fn) {
    if (document.readyState !== 'loading') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function make(tag, cls, html) {
    var e = document.createElement(tag);
    if (cls) {
      e.className = cls;
    }
    if (html != null) {
      e.innerHTML = html;
    }
    return e;
  }

  function safeQueryAll(selector) {
    if (!selector) {
      return [];
    }
    try {
      return Array.prototype.slice.call(document.querySelectorAll(selector));
    } catch (e) {
      return [];
    }
  }

  function ensurePositioned(node) {
    var pos = window.getComputedStyle(node).position;
    if (pos === 'static' || pos === '') {
      node.style.position = 'relative';
    }
  }

  function store(type) {
    try {
      var s = window[type];
      var k = '__jf';
      s.setItem(k, '1');
      s.removeItem(k);
      return s;
    } catch (e) {
      return null;
    }
  }
  var local = store('localStorage');
  var session = store('sessionStorage');

  function ajax(action, data, cb) {
    var xhr = new XMLHttpRequest();
    var body = 'action=' + encodeURIComponent(action) + '&token=' + encodeURIComponent(C.token || '') + '&ajax=1';
    var k;
    for (k in data) {
      if (Object.prototype.hasOwnProperty.call(data, k)) {
        body += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(data[k]);
      }
    }
    xhr.open('POST', C.ajax, true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.onreadystatechange = function () {
      if (xhr.readyState !== 4) {
        return;
      }
      var res = null;
      try {
        res = JSON.parse(xhr.responseText);
      } catch (e) {
        res = null;
      }
      if (!res) {
        cb({ ok: false, error: T.error });
      } else {
        cb(res);
      }
    };
    xhr.send(body);
  }

  /* ------------------------------------------------------------------ */
  /* Tarjeta (respuesta a un clic del cliente, nunca sale sola)          */
  /* ------------------------------------------------------------------ */

  function closeCard() {
    var o = document.querySelector('.jfs-overlay');
    if (o && o.parentNode) {
      o.parentNode.removeChild(o);
    }
    document.removeEventListener('keydown', escClose);
  }

  function escClose(e) {
    if (e.keyCode === 27) {
      closeCard();
    }
  }

  function card(html, extraClass) {
    closeCard();
    var overlay = make('div', 'jfs-overlay');
    var box = make('div', 'jfs-card' + (extraClass ? ' ' + extraClass : ''));
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.innerHTML = '<button type="button" class="jfs-card-x" aria-label="' + esc(T.close) + '">&times;</button>' + html;
    overlay.appendChild(box);
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) {
        closeCard();
      }
    });
    box.querySelector('.jfs-card-x').addEventListener('click', closeCard);
    document.addEventListener('keydown', escClose);
    document.body.appendChild(overlay);
    bindCopy(box);
    return box;
  }

  function couponHtml(r) {
    return '<div class="jfs-coupon">' +
      '<div class="jfs-coupon-label">' + esc(T.yourCode) + '</div>' +
      '<div class="jfs-coupon-code"><code>' + esc(r.code) + '</code>' +
      '<button type="button" class="jfs-copy" data-code="' + esc(r.code) + '">' + esc(T.copy) + '</button></div>' +
      (r.prize ? '<div class="jfs-coupon-prize">' + esc(r.prize) + '</div>' : '') +
      (r.until ? '<div class="jfs-coupon-until">' + esc(T.validUntil) + ' ' + esc(r.until) + '. ' + esc(T.auto) + '</div>' : '') +
      '</div>';
  }

  function loginHtml(msg) {
    return '<p class="jfs-card-text">' + esc(msg || T.login) + '</p>' +
      '<p><a class="jfs-btn" href="' + esc(C.login) + '">' + esc(T.loginBtn) + '</a></p>';
  }

  function bindCopy(root) {
    var btns = root.querySelectorAll('.jfs-copy');
    Array.prototype.forEach.call(btns, function (b) {
      b.addEventListener('click', function () {
        var code = b.getAttribute('data-code');
        var done = function () {
          b.textContent = T.copied;
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(code).then(done, function () {});
        } else {
          var t = document.createElement('textarea');
          t.value = code;
          document.body.appendChild(t);
          t.select();
          try {
            document.execCommand('copy');
            done();
          } catch (e) {}
          document.body.removeChild(t);
        }
      });
    });
  }

  /* ------------------------------------------------------------------ */
  /* Copos de nieve                                                      */
  /* ------------------------------------------------------------------ */

  function flakeSprite(size) {
    var c = document.createElement('canvas');
    var pad = 2;
    c.width = c.height = size + pad * 2;
    var g = c.getContext('2d');
    var r = size / 2;
    g.translate(r + pad, r + pad);
    g.strokeStyle = 'rgba(255,255,255,0.95)';
    g.lineCap = 'round';
    g.lineWidth = Math.max(1, size / 14);
    g.shadowColor = 'rgba(160,190,220,0.9)';
    g.shadowBlur = size / 6;
    var i;
    for (i = 0; i < 6; i++) {
      g.save();
      g.rotate(i * Math.PI / 3);
      g.beginPath();
      g.moveTo(0, 0);
      g.lineTo(0, -r);
      // ramitas del copo
      g.moveTo(0, -r * 0.45);
      g.lineTo(-r * 0.25, -r * 0.65);
      g.moveTo(0, -r * 0.45);
      g.lineTo(r * 0.25, -r * 0.65);
      g.moveTo(0, -r * 0.72);
      g.lineTo(-r * 0.16, -r * 0.86);
      g.moveTo(0, -r * 0.72);
      g.lineTo(r * 0.16, -r * 0.86);
      g.stroke();
      g.restore();
    }
    g.beginPath();
    g.fillStyle = '#fff';
    g.arc(0, 0, Math.max(1, size / 12), 0, Math.PI * 2);
    g.fill();
    return c;
  }

  function snow(o) {
    if (reduced || (!o.mobile && isMobile())) {
      return;
    }
    var canvas = make('canvas', 'jfs-snow');
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);
    var ctx = canvas.getContext('2d');
    if (!ctx) {
      return;
    }
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var W = 0;
    var H = 0;
    var sizes = { small: [6, 12], medium: [9, 18], large: [13, 26] }[o.size] || [9, 18];
    var speed = { slow: 0.55, normal: 1, fast: 1.8 }[o.speed] || 1;
    var count = Math.max(5, Math.round(o.count * (isMobile() ? 0.5 : 1)));
    var sprites = [];
    var i;
    for (i = 0; i < 4; i++) {
      sprites.push(flakeSprite(Math.round((sizes[0] + (sizes[1] - sizes[0]) * i / 3) * dpr)));
    }
    var flakes = [];

    function resize() {
      W = window.innerWidth;
      H = window.innerHeight;
      canvas.width = W * dpr;
      canvas.height = H * dpr;
      canvas.style.width = W + 'px';
      canvas.style.height = H + 'px';
    }

    function flake(top) {
      var s = Math.floor(Math.random() * sprites.length);
      return {
        s: s,
        x: Math.random() * W,
        y: top ? -20 : Math.random() * H,
        vy: (0.35 + Math.random() * 0.6 + s * 0.12) * speed,
        phase: Math.random() * Math.PI * 2,
        sway: 0.3 + Math.random() * 0.8,
        rot: Math.random() * Math.PI,
        vr: (Math.random() - 0.5) * 0.02,
        a: 0.55 + Math.random() * 0.45
      };
    }

    resize();
    for (i = 0; i < count; i++) {
      flakes.push(flake(false));
    }
    window.addEventListener('resize', resize);

    var running = true;
    document.addEventListener('visibilitychange', function () {
      running = !document.hidden;
      if (running) {
        requestAnimationFrame(tick);
      }
    });

    var last = 0;
    function tick(t) {
      if (!running) {
        return;
      }
      var dt = last ? Math.min(3, (t - last) / 16.7) : 1;
      last = t;
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      var j;
      for (j = 0; j < flakes.length; j++) {
        var f = flakes[j];
        f.phase += 0.012 * dt;
        f.y += f.vy * dt;
        f.x += Math.sin(f.phase) * f.sway * 0.5 * dt;
        f.rot += f.vr * dt;
        if (f.y > H + 20 || f.x < -30 || f.x > W + 30) {
          flakes[j] = flake(true);
          continue;
        }
        var sp = sprites[f.s];
        ctx.save();
        ctx.globalAlpha = f.a;
        ctx.translate(f.x * dpr, f.y * dpr);
        ctx.rotate(f.rot);
        ctx.drawImage(sp, -sp.width / 2, -sp.height / 2);
        ctx.restore();
      }
      requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }

  /* ------------------------------------------------------------------ */
  /* Gorro de Papá Noel sobre el logo                                    */
  /* ------------------------------------------------------------------ */

  var HAT_SVG = '<svg viewBox="0 0 200 170" overflow="visible" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
    '<defs>' +
    '<linearGradient id="jfsHatRed" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ef3b3b"/><stop offset=".55" stop-color="#c8161e"/><stop offset="1" stop-color="#8a0a12"/></linearGradient>' +
    '<linearGradient id="jfsHatShade" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#000" stop-opacity=".0"/><stop offset="1" stop-color="#000" stop-opacity=".28"/></linearGradient>' +
    '<radialGradient id="jfsFur" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#ffffff"/><stop offset=".7" stop-color="#f2f2f2"/><stop offset="1" stop-color="#d6dbe0"/></radialGradient>' +
    '</defs>' +
    // cuerpo del gorro, con la punta caída hacia la derecha
    '<path d="M26 128 C28 80 58 36 104 30 C140 26 168 40 178 70 C184 88 186 104 182 116 C176 100 168 86 156 80 C154 96 152 112 152 128 Z" fill="url(#jfsHatRed)"/>' +
    '<path d="M50 124 C54 88 76 56 108 42 C88 62 74 92 72 124 Z" fill="#fff" opacity=".18"/>' +
    '<path d="M26 128 C28 80 58 36 104 30 C140 26 168 40 178 70 C184 88 186 104 182 116 C176 100 168 86 156 80 C154 96 152 112 152 128 Z" fill="url(#jfsHatShade)"/>' +
    // ribete de pelo
    '<g fill="url(#jfsFur)">' +
    '<rect x="10" y="116" width="156" height="34" rx="17"/>' +
    '<circle cx="22" cy="126" r="13"/><circle cx="40" cy="120" r="12"/><circle cx="60" cy="118" r="12"/><circle cx="82" cy="117" r="12"/>' +
    '<circle cx="104" cy="117" r="12"/><circle cx="126" cy="118" r="12"/><circle cx="146" cy="121" r="12"/><circle cx="160" cy="129" r="12"/>' +
    '<circle cx="24" cy="142" r="11"/><circle cx="46" cy="147" r="10"/><circle cx="70" cy="148" r="10"/><circle cx="94" cy="148" r="10"/>' +
    '<circle cx="118" cy="148" r="10"/><circle cx="140" cy="146" r="10"/><circle cx="157" cy="140" r="10"/>' +
    '</g>' +
    // borla
    '<g fill="url(#jfsFur)">' +
    '<circle cx="182" cy="120" r="15"/><circle cx="173" cy="113" r="8"/><circle cx="191" cy="112" r="8"/><circle cx="191" cy="129" r="8"/><circle cx="173" cy="129" r="8"/>' +
    '</g>' +
    '</svg>';

  function hat(o) {
    var selectors = o.selector ? [o.selector] : [
      '#_desktop_logo img', '#_mobile_logo img', '#desktop_logo img', '#mobile_logo img', '.header-logo img',
      '.header__logo img', '.logo-wrapper img', '#header .logo img', '#header img.logo', 'a.navbar-brand img', 'img.logo'
    ];
    var found = [];
    var k;
    for (k = 0; k < selectors.length && found.length < 3; k++) {
      safeQueryAll(selectors[k]).forEach(function (img) {
        if (found.indexOf(img) === -1 && found.length < 3) {
          found.push(img);
        }
      });
    }
    found.forEach(function (img) {
      var parent = img.parentNode;
      if (!parent || parent.querySelector('.jfs-hat')) {
        return;
      }
      ensurePositioned(parent);
      if (window.getComputedStyle(parent).overflow === 'hidden') {
        parent.style.overflow = 'visible';
      }
      var h = make('span', 'jfs-hat', HAT_SVG);
      parent.appendChild(h);

      function place() {
        var lh = img.offsetHeight;
        var lw = img.offsetWidth;
        if (!lh || !lw) {
          h.style.display = 'none';
          return;
        }
        h.style.display = 'block';
        var w = Math.max(18, lh * o.size / 100);
        var hh = w * 0.85;
        var right = o.side === 'right';
        var left = right ? img.offsetLeft + lw - w * 0.72 : img.offsetLeft - w * 0.28;
        h.style.width = w + 'px';
        h.style.height = hh + 'px';
        h.style.left = (left + o.x) + 'px';
        h.style.top = (img.offsetTop - hh * 0.62 + o.y) + 'px';
        h.style.transform = (right ? 'scaleX(-1) ' : '') + 'rotate(' + o.rotate + 'deg)';
      }
      place();
      img.addEventListener('load', place);
      window.addEventListener('resize', place);
      // Temas que colocan el logo tarde
      setTimeout(place, 600);
      setTimeout(place, 2000);
    });
  }

  /* ------------------------------------------------------------------ */
  /* Guirnalda                                                           */
  /* ------------------------------------------------------------------ */

  var BULB_COLORS = ['#ff3b3b', '#ffd23f', '#3ddc84', '#3fa9ff', '#ff6ad5'];

  function garlandSvg(width, style) {
    var span = width < 600 ? 80 : 120;
    var n = Math.max(2, Math.round(width / span));
    span = width / n;
    var sag = style === 'pine' ? 22 : 16;
    var top = 4;
    var path = 'M0 ' + top;
    var bulbs = '';
    var balls = '';
    var i;
    var b = 0;
    for (i = 0; i < n; i++) {
      var x0 = i * span;
      var x1 = x0 + span;
      path += ' Q' + (x0 + span / 2) + ' ' + (top + sag * 2) + ' ' + x1 + ' ' + top;
      // bombillas a lo largo de la curva
      var parts = style === 'pine' ? [0.25, 0.75] : [0.2, 0.5, 0.8];
      var p;
      for (p = 0; p < parts.length; p++) {
        var t = parts[p];
        var bx = (1 - t) * (1 - t) * x0 + 2 * (1 - t) * t * (x0 + span / 2) + t * t * x1;
        var by = (1 - t) * (1 - t) * top + 2 * (1 - t) * t * (top + sag * 2) + t * t * top;
        var col = BULB_COLORS[b % BULB_COLORS.length];
        bulbs += '<g class="jfs-bulb jfs-b' + (b % 2) + '" transform="translate(' + bx.toFixed(1) + ' ' + by.toFixed(1) + ') rotate(' + ((t - 0.5) * -40).toFixed(0) + ')">' +
          '<rect x="-2.5" y="0" width="5" height="5" rx="1" fill="#2b3a2b"/>' +
          '<ellipse class="jfs-glow" cx="0" cy="11" rx="7" ry="9" fill="' + col + '" opacity=".35"/>' +
          '<ellipse cx="0" cy="10" rx="4" ry="6" fill="' + col + '"/>' +
          '<ellipse cx="-1.3" cy="8" rx="1.2" ry="2" fill="#fff" opacity=".7"/></g>';
        b++;
      }
      if (style === 'pine') {
        var cx = x0 + span / 2;
        var cy = top + sag + 6;
        var bc = i % 2 ? '#d4a017' : '#c8102e';
        balls += '<line x1="' + cx + '" y1="' + (cy - 4) + '" x2="' + cx + '" y2="' + (cy + 8) + '" stroke="#d4a017" stroke-width="1"/>' +
          '<circle cx="' + cx + '" cy="' + (cy + 15) + '" r="8" fill="' + bc + '"/>' +
          '<circle cx="' + (cx - 3) + '" cy="' + (cy + 12) + '" r="2.4" fill="#fff" opacity=".6"/>';
      }
    }
    var h = top + sag + (style === 'pine' ? 34 : 26);
    var wire = style === 'pine'
      ? '<path d="' + path + '" fill="none" stroke="#174d26" stroke-width="16" stroke-linecap="round"/>' +
        '<path d="' + path + '" fill="none" stroke="#2f7d3f" stroke-width="22" stroke-dasharray="1.5 3" stroke-linecap="round"/>' +
        '<path d="' + path + '" fill="none" stroke="#4fa35c" stroke-width="12" stroke-dasharray="1 4" stroke-linecap="round" opacity=".8"/>'
      : '<path d="' + path + '" fill="none" stroke="#1d2b1d" stroke-width="2"/>';

    return '<svg width="' + width + '" height="' + h + '" viewBox="0 0 ' + width + ' ' + h + '" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
      wire + balls + bulbs + '</svg>';
  }

  function garland(o) {
    if (!o.mobile && isMobile()) {
      return;
    }
    var holder = make('div', 'jfs-garland' + (o.blink && !reduced ? ' jfs-blink' : '') + (o.position === 'top' ? ' jfs-garland-top' : ''));
    holder.setAttribute('aria-hidden', 'true');
    if (o.position === 'top') {
      document.body.appendChild(holder);
    } else {
      var target = (o.selector && safeQueryAll(o.selector)[0]) || document.getElementById('header') || document.querySelector('header');
      if (!target) {
        return;
      }
      ensurePositioned(target);
      target.insertBefore(holder, target.firstChild);
    }
    function draw() {
      var w = holder.offsetWidth || window.innerWidth;
      holder.innerHTML = garlandSvg(w, o.style);
    }
    draw();
    var tm = null;
    window.addEventListener('resize', function () {
      clearTimeout(tm);
      tm = setTimeout(draw, 200);
    });
  }

  /* ------------------------------------------------------------------ */
  /* Barra con cuenta atrás                                              */
  /* ------------------------------------------------------------------ */

  function bar(o) {
    var closedKey = 'jfs-bar-' + o.key;
    if (o.close && local && local.getItem(closedKey) === C.day) {
      return;
    }
    var offset = o.now - Date.now();
    var el = make('div', 'jfs-bar');
    el.style.background = o.bg;
    el.style.color = o.color;
    el.setAttribute('role', 'region');
    var inner = make('div', 'jfs-bar-inner');
    el.appendChild(inner);
    if (o.close) {
      var x = make('button', 'jfs-bar-x', '&times;');
      x.type = 'button';
      x.setAttribute('aria-label', T.close);
      x.style.color = o.color;
      x.addEventListener('click', function () {
        if (local) {
          local.setItem(closedKey, C.day);
        }
        if (el.parentNode) {
          el.parentNode.removeChild(el);
        }
      });
      el.appendChild(x);
    }

    function fmt(ms) {
      var s = Math.floor(ms / 1000);
      var d = Math.floor(s / 86400);
      s -= d * 86400;
      var h = Math.floor(s / 3600);
      s -= h * 3600;
      var m = Math.floor(s / 60);
      s -= m * 60;
      var pad = function (n) {
        return (n < 10 ? '0' : '') + n;
      };
      return (d > 0 ? d + ' ' + (d === 1 ? T.day : T.days) + ' ' : '') + pad(h) + ':' + pad(m) + ':' + pad(s);
    }

    function wrap(html) {
      return o.link ? '<a href="' + esc(o.link) + '" style="color:inherit">' + html + '</a>' : html;
    }

    var timer = null;
    function render() {
      var left = o.target ? o.target - (Date.now() + offset) : 0;
      if (o.target && left <= 0) {
        clearInterval(timer);
        if (!o.after) {
          if (el.parentNode) {
            el.parentNode.removeChild(el);
          }
          return;
        }
        inner.innerHTML = wrap(esc(o.after));
        return;
      }
      var text = esc(o.text);
      text = o.target ? text.replace('{cuenta}', '<strong class="jfs-count">' + fmt(left) + '</strong>') : text.replace('{cuenta}', '');
      inner.innerHTML = wrap(text);
    }
    render();
    if (o.target) {
      timer = setInterval(render, 1000);
    }
    document.body.insertBefore(el, document.body.firstChild);
  }

  /* ------------------------------------------------------------------ */
  /* Marco de esquina en las fotos                                       */
  /* ------------------------------------------------------------------ */

  var MIRROR = {
    horizontal: { tl: 'tr', tr: 'tl', bl: 'br', br: 'bl' },
    vertical: { tl: 'bl', bl: 'tl', tr: 'br', br: 'tr' },
    diagonal: { tl: 'br', br: 'tl', tr: 'bl', bl: 'tr' }
  };
  var FLIP = { tl: '', tr: 'scaleX(-1)', bl: 'scaleY(-1)', br: 'scale(-1,-1)' };

  function frame(o) {
    if (!o.selector) {
      return;
    }
    var corners = [o.corner];
    if (MIRROR[o.mirror]) {
      corners.push(MIRROR[o.mirror][o.corner]);
    }
    function apply() {
      safeQueryAll(o.selector).forEach(function (box) {
        if (box.getAttribute('data-jfs-frame')) {
          return;
        }
        box.setAttribute('data-jfs-frame', '1');
        ensurePositioned(box);
        corners.forEach(function (c) {
          var img = make('img', 'jfs-frame jfs-frame-' + c);
          img.src = o.img;
          img.alt = '';
          img.setAttribute('aria-hidden', 'true');
          img.style.width = o.size + '%';
          if (FLIP[c]) {
            img.style.transform = FLIP[c];
          }
          box.appendChild(img);
        });
      });
    }
    apply();
    watch(apply);
  }

  /* Cambios del DOM (búsqueda por facetas, scroll infinito, combinaciones) */
  var watchers = [];
  var observerOn = false;
  function watch(fn) {
    watchers.push(fn);
    if (observerOn || !window.MutationObserver) {
      return;
    }
    observerOn = true;
    var tm = null;
    new MutationObserver(function () {
      clearTimeout(tm);
      tm = setTimeout(function () {
        watchers.forEach(function (w) {
          w();
        });
      }, 300);
    }).observe(document.body, { childList: true, subtree: true });
  }

  /* ------------------------------------------------------------------ */
  /* Insignias                                                           */
  /* ------------------------------------------------------------------ */

  function badges(list) {
    var css = '';
    list.forEach(function (b) {
      css += '.product-flag.' + b.cls + ',.product-flags .' + b.cls + '{background:' + b.bg + '!important;color:' + b.color + '!important}';
    });
    var st = make('style');
    st.appendChild(document.createTextNode(css));
    document.head.appendChild(st);

    // Antes de PS 1.7.6 no hay hook para las etiquetas: se ponen aquí
    var withIds = list.filter(function (b) {
      return b.ids && b.ids.length;
    });
    if (!withIds.length) {
      return;
    }
    function apply() {
      safeQueryAll('[data-id-product]').forEach(function (m) {
        var id = parseInt(m.getAttribute('data-id-product'), 10);
        var flags = m.querySelector('.product-flags');
        if (!flags) {
          return;
        }
        withIds.forEach(function (b) {
          if (b.ids.indexOf(id) !== -1 && !flags.querySelector('.' + b.cls)) {
            var li = make('li', 'product-flag ' + b.cls);
            li.textContent = b.text;
            flags.appendChild(li);
          }
        });
      });
    }
    apply();
    watch(apply);
  }

  /* ------------------------------------------------------------------ */
  /* Arbolitos y minijuego                                               */
  /* ------------------------------------------------------------------ */

  var TREE_SVG = '<svg viewBox="0 0 100 130" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
    '<defs><linearGradient id="jfsTree" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#1b6b34"/><stop offset=".5" stop-color="#2e9a4b"/><stop offset="1" stop-color="#145227"/></linearGradient></defs>' +
    '<rect x="43" y="108" width="14" height="16" rx="2" fill="#7a4a24"/>' +
    '<path d="M50 14 L82 56 L66 56 L90 86 L72 86 L96 112 L4 112 L28 86 L10 86 L34 56 L18 56 Z" fill="url(#jfsTree)"/>' +
    '<path d="M20 86 Q50 96 80 80 M28 56 Q50 66 72 52 M14 112 Q50 118 88 106" stroke="#ffd23f" stroke-width="1.6" fill="none" opacity=".85"/>' +
    '<g class="jfs-tree-lights">' +
    '<circle cx="34" cy="62" r="3.6" fill="#ff3b3b"/><circle cx="60" cy="58" r="3.6" fill="#3fa9ff"/>' +
    '<circle cx="46" cy="78" r="3.6" fill="#ffd23f"/><circle cx="70" cy="90" r="3.6" fill="#ff3b3b"/>' +
    '<circle cx="28" cy="94" r="3.6" fill="#ff6ad5"/><circle cx="52" cy="100" r="3.6" fill="#3ddc84"/>' +
    '<circle cx="78" cy="106" r="3.6" fill="#ffd23f"/><circle cx="20" cy="108" r="3.6" fill="#3fa9ff"/>' +
    '</g>' +
    '<path class="jfs-tree-star" d="M50 2 L53.5 10.5 L62.5 11 L55.5 16.5 L58 25 L50 20 L42 25 L44.5 16.5 L37.5 11 L46.5 10.5 Z" fill="#ffd23f" stroke="#e0a800" stroke-width="1"/>' +
    '<rect x="62" y="114" width="16" height="12" rx="1.5" fill="#c8102e"/><rect x="68.5" y="114" width="3" height="12" fill="#ffd23f"/>' +
    '<rect x="24" y="116" width="13" height="10" rx="1.5" fill="#3fa9ff"/><rect x="29" y="116" width="3" height="10" fill="#fff"/>' +
    '</svg>';

  function trees(o, game) {
    var mobile = isMobile();
    var positions = [];
    if (o.show && (o.mobile || !mobile)) {
      positions = o.pos === 'both' ? ['left', 'right'] : [o.pos];
    }
    if (game && positions.indexOf('right') === -1 && positions.indexOf('left') === -1) {
      positions = ['right'];
    }
    positions.forEach(function (side, idx) {
      var t = make('div', 'jfs-tree jfs-tree-' + side + (reduced ? '' : ' jfs-twinkle'), TREE_SVG);
      var size = mobile ? Math.min(o.size, 56) : o.size;
      t.style.width = Math.round(size * 100 / 130) + 'px';
      t.style.height = size + 'px';
      var isGame = game && (side === 'right' || positions.length === 1 || idx === positions.length - 1);
      if (isGame) {
        setupGame(t, game);
      } else {
        t.setAttribute('aria-hidden', 'true');
      }
      document.body.appendChild(t);
    });
  }

  function setupGame(t, game) {
    t.className += ' jfs-game';
    t.setAttribute('role', 'button');
    t.setAttribute('tabindex', '0');
    t.setAttribute('title', game.hint);
    t.setAttribute('aria-label', game.hint);
    var bubble = make('div', 'jfs-bubble');
    bubble.textContent = game.hint;
    t.appendChild(bubble);
    var hintKey = 'jfs-hint-' + C.day;
    if (!(session && session.getItem(hintKey))) {
      t.className += ' jfs-show-bubble';
      setTimeout(function () {
        t.className = t.className.replace(' jfs-show-bubble', '');
      }, 7000);
      if (session) {
        session.setItem(hintKey, '1');
      }
    }
    var busy = false;
    function play() {
      if (busy) {
        return;
      }
      if (!C.logged) {
        card(loginHtml(T.login), 'jfs-card-game');
        return;
      }
      busy = true;
      t.className += ' jfs-shake';
      ajax('game_play', {}, function (r) {
        setTimeout(function () {
          busy = false;
          t.className = t.className.replace(' jfs-shake', '');
          if (r.login) {
            card(loginHtml(r.error), 'jfs-card-game');
          } else if (!r.ok) {
            card('<p class="jfs-card-text">' + esc(r.error || T.error) + '</p>', 'jfs-card-game');
          } else if (r.win) {
            card('<div class="jfs-card-icon">🎁</div><p class="jfs-card-text jfs-win">' + esc(r.text) + '</p>' + couponHtml(r), 'jfs-card-game');
            if (!reduced) {
              confetti(2.5);
            }
          } else {
            card('<div class="jfs-card-icon">🎄</div><p class="jfs-card-text">' + esc(r.text) + '</p>', 'jfs-card-game');
          }
        }, reduced ? 0 : 900);
      });
    }
    t.addEventListener('click', play);
    t.addEventListener('keydown', function (e) {
      if (e.keyCode === 13 || e.keyCode === 32) {
        e.preventDefault();
        play();
      }
    });
  }

  /* ------------------------------------------------------------------ */
  /* Papá Noel en trineo y Reyes Magos en camello                        */
  /* ------------------------------------------------------------------ */

  function reindeer(x, y) {
    return '<g transform="translate(' + x + ' ' + y + ')"><g class="jfs-gallop">' +
      '<path d="M2 30 L-4 44 M8 30 L6 46 M30 30 L36 44 M36 29 L44 40" stroke="#5b3a1c" stroke-width="3" stroke-linecap="round"/>' +
      '<ellipse cx="20" cy="24" rx="20" ry="9" fill="#8b5a2b"/>' +
      '<path d="M34 20 Q42 10 44 4 L50 6 Q46 16 40 26 Z" fill="#8b5a2b"/>' +
      '<ellipse cx="50" cy="6" rx="8" ry="5" fill="#8b5a2b"/>' +
      '<circle cx="57" cy="7" r="2.4" fill="#3a2410"/>' +
      '<circle cx="50" cy="4" r="1.2" fill="#111"/>' +
      '<path d="M46 1 L42 -10 M42 -10 L38 -14 M42 -10 L46 -16 M50 1 L52 -10 M52 -10 L48 -15 M52 -10 L57 -14" stroke="#6b4320" stroke-width="2" stroke-linecap="round" fill="none"/>' +
      '<path d="M4 20 Q20 28 36 20" stroke="#c8102e" stroke-width="3" fill="none"/>' +
      '<circle cx="20" cy="26" r="2.4" fill="#ffd23f"/>' +
      '</g></g>';
  }

  var SANTA_SVG = '<svg viewBox="0 0 300 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
    // riendas
    '<path d="M98 58 Q140 40 176 40 M98 60 Q170 46 236 40" stroke="#6b4320" stroke-width="1.5" fill="none"/>' +
    reindeer(168, 26) + reindeer(228, 20) +
    // saco
    '<path d="M12 50 Q6 26 26 22 Q40 18 44 34 L46 54 Z" fill="#8b5a2b"/>' +
    '<path d="M22 24 Q28 16 36 22" stroke="#5b3a1c" stroke-width="3" fill="none"/>' +
    // Papá Noel
    '<path d="M50 56 Q48 30 64 28 Q80 28 80 56 Z" fill="#d0151e"/>' +
    '<circle cx="66" cy="22" r="9" fill="#f6c7a1"/>' +
    '<path d="M57 24 Q66 42 75 24 Q72 34 66 36 Q60 34 57 24 Z" fill="#fff"/>' +
    '<path d="M56 18 Q60 4 76 8 Q86 12 88 22 Q80 14 74 16 Z" fill="#d0151e"/>' +
    '<circle cx="89" cy="23" r="3.6" fill="#fff"/>' +
    '<rect x="55" y="15" width="22" height="5" rx="2.5" fill="#fff"/>' +
    '<path d="M78 40 Q90 34 98 42" stroke="#d0151e" stroke-width="6" stroke-linecap="round" fill="none"/>' +
    '<circle cx="99" cy="43" r="3.4" fill="#222"/>' +
    // trineo
    '<path d="M30 52 L104 52 Q112 52 112 62 L108 70 Q104 76 92 76 L40 76 Q30 76 28 66 Z" fill="#b30f19"/>' +
    '<path d="M34 56 L100 56" stroke="#ffd23f" stroke-width="2"/>' +
    '<path d="M22 86 L112 86 Q126 86 124 74" stroke="#d4a017" stroke-width="3.5" fill="none" stroke-linecap="round"/>' +
    '<path d="M44 76 L42 86 M96 76 L98 86" stroke="#d4a017" stroke-width="3"/>' +
    '</svg>';

  function camel(x, robe, crown) {
    return '<g transform="translate(' + x + ' 0)"><g class="jfs-walk">' +
      '<path d="M14 62 L12 92 M22 63 L24 92 M50 62 L48 92 M58 60 L62 92" stroke="#b07a3c" stroke-width="4" stroke-linecap="round"/>' +
      '<path d="M8 62 Q6 44 22 40 Q30 26 40 38 Q50 30 58 42 Q66 46 66 54 L70 34 Q72 22 80 20 L86 22 Q88 28 82 30 L78 32 L74 58 Q70 66 58 66 L14 66 Q8 66 8 62 Z" fill="#c8924c"/>' +
      '<circle cx="82" cy="24" r="1.4" fill="#222"/>' +
      // manta y rey
      '<path d="M24 44 Q36 38 50 44 L50 56 L24 56 Z" fill="' + robe + '"/>' +
      '<path d="M28 44 L32 18 Q37 12 42 18 L46 44 Z" fill="' + robe + '"/>' +
      '<circle cx="37" cy="12" r="6" fill="#e9b98d"/>' +
      '<path d="M31 7 L31 1 L34 4 L37 -1 L40 4 L43 1 L43 7 Z" fill="' + crown + '"/>' +
      '<path d="M44 26 L54 30" stroke="' + robe + '" stroke-width="4" stroke-linecap="round"/>' +
      '<rect x="52" y="27" width="7" height="6" rx="1" fill="#ffd23f"/>' +
      '</g></g>';
  }

  var REYES_SVG = '<svg viewBox="0 -14 330 112" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
    camel(0, '#2f7d3f', '#ffd23f') + camel(92, '#6c2a8c', '#ffd23f') + camel(184, '#b3121f', '#ffd23f') +
    '<g class="jfs-star"><path d="M300 -6 L304 4 L314 5 L306 11 L309 21 L300 15 L291 21 L294 11 L286 5 L296 4 Z" fill="#ffd23f"/>' +
    '<path d="M288 8 L262 18 M290 12 L268 26" stroke="#ffe680" stroke-width="2" stroke-linecap="round" opacity=".7"/></g>' +
    '</svg>';

  function sleigh(o) {
    if (reduced || (!o.mobile && isMobile())) {
      return;
    }
    var running = false;
    function pass() {
      if (running || document.hidden) {
        return;
      }
      running = true;
      var w = isMobile() ? Math.round(o.size * 0.7) : o.size;
      var el = make('div', 'jfs-sleigh jfs-sleigh-' + o.kind, o.kind === 'reyes' ? REYES_SVG : SANTA_SVG);
      el.style.width = w + 'px';
      var vh = window.innerHeight;
      el.style.top = Math.round(vh * (0.06 + Math.random() * 0.2)) + 'px';
      document.body.appendChild(el);
      var vw = window.innerWidth;
      // los Reyes van más despacio que el trineo
      var duration = Math.max(9000, Math.min(26000, vw * (o.kind === 'reyes' ? 22 : 12)));
      var from = 'translateX(' + (-w - 20) + 'px)';
      var to = 'translateX(' + (vw + 20) + 'px)';
      var done = function () {
        if (el.parentNode) {
          el.parentNode.removeChild(el);
        }
        running = false;
      };
      if (el.animate) {
        var a = el.animate([{ transform: from }, { transform: to }], { duration: duration, easing: 'linear' });
        a.onfinish = done;
      } else {
        el.style.transform = from;
        el.style.transition = 'transform ' + duration + 'ms linear';
        setTimeout(function () {
          el.style.transform = to;
        }, 30);
        setTimeout(done, duration + 100);
      }
    }
    setTimeout(pass, 4000);
    setInterval(pass, Math.max(20, o.every) * 1000);
  }

  /* ------------------------------------------------------------------ */
  /* Favicon                                                             */
  /* ------------------------------------------------------------------ */

  function favicon(url) {
    safeQueryAll('link[rel~="icon"]').forEach(function (l) {
      l.parentNode.removeChild(l);
    });
    var l = make('link');
    l.rel = 'icon';
    l.href = url;
    document.head.appendChild(l);
  }

  /* ------------------------------------------------------------------ */
  /* Confeti                                                             */
  /* ------------------------------------------------------------------ */

  function confetti(seconds) {
    if (reduced) {
      return;
    }
    var canvas = make('canvas', 'jfs-confetti');
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);
    var ctx = canvas.getContext('2d');
    var W = canvas.width = window.innerWidth;
    var H = canvas.height = window.innerHeight;
    var colors = ['#ffd23f', '#ff3b3b', '#3fa9ff', '#3ddc84', '#ff6ad5', '#ffffff', '#c0a062'];
    var parts = [];
    var n = isMobile() ? 90 : 180;
    var i;
    for (i = 0; i < n; i++) {
      parts.push({
        x: W / 2 + (Math.random() - 0.5) * W * 0.3,
        y: H * 0.35 + (Math.random() - 0.5) * 60,
        vx: (Math.random() - 0.5) * 16,
        vy: -6 - Math.random() * 12,
        w: 5 + Math.random() * 6,
        h: 8 + Math.random() * 8,
        r: Math.random() * Math.PI,
        vr: (Math.random() - 0.5) * 0.3,
        c: colors[Math.floor(Math.random() * colors.length)]
      });
    }
    var end = Date.now() + seconds * 1000;
    function tick() {
      ctx.clearRect(0, 0, W, H);
      var left = end - Date.now();
      parts.forEach(function (p) {
        p.vy += 0.28;
        p.vx *= 0.985;
        p.x += p.vx;
        p.y += p.vy;
        p.r += p.vr;
        ctx.save();
        ctx.globalAlpha = Math.max(0, Math.min(1, left / 800));
        ctx.translate(p.x, p.y);
        ctx.rotate(p.r);
        ctx.fillStyle = p.c;
        ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h * Math.abs(Math.cos(p.r * 2)));
        ctx.restore();
      });
      if (left > 0) {
        requestAnimationFrame(tick);
      } else if (canvas.parentNode) {
        canvas.parentNode.removeChild(canvas);
      }
    }
    requestAnimationFrame(tick);
  }

  function newyear(o) {
    var key = 'jfs-ny-' + C.day;
    if (session && session.getItem(key)) {
      return;
    }
    if (session) {
      session.setItem(key, '1');
    }
    setTimeout(function () {
      confetti(o.duration);
    }, 800);
  }

  /* ------------------------------------------------------------------ */
  /* Calendario de adviento                                              */
  /* ------------------------------------------------------------------ */

  function advent(o) {
    var btn = make('button', 'jfs-advent-btn jfs-advent-' + o.side, '<span class="jfs-advent-ico">🎁</span><span class="jfs-advent-txt">' + esc(o.title) + '</span>');
    btn.type = 'button';
    document.body.appendChild(btn);

    var start = o.start ? o.start.split('-') : null;
    function labelFor(n) {
      if (!start) {
        return n;
      }
      var d = new Date(parseInt(start[0], 10), parseInt(start[1], 10) - 1, parseInt(start[2], 10) + n - 1);
      return d.getDate();
    }
    // Orden de las casillas mezclado (siempre el mismo), como en un calendario de verdad
    var order = [];
    var i;
    for (i = 1; i <= o.count; i++) {
      order.push(i);
    }
    var seed = 7;
    for (i = order.length - 1; i > 0; i--) {
      seed = (seed * 9301 + 49297) % 233280;
      var j = Math.floor(seed / 233280 * (i + 1));
      var tmp = order[i];
      order[i] = order[j];
      order[j] = tmp;
    }

    var opened = {};

    function doorHtml(n) {
      var cls = 'jfs-door';
      var state = '';
      if (opened[n]) {
        cls += ' jfs-open';
        state = '<span class="jfs-door-check">✓</span>';
      } else if (n === o.today) {
        cls += ' jfs-today';
      } else if (n > o.today) {
        cls += ' jfs-locked';
      } else {
        cls += o.past ? ' jfs-past-ok' : ' jfs-missed';
      }
      return '<button type="button" class="' + cls + '" data-day="' + n + '"><span class="jfs-door-num">' + labelFor(n) + '</span>' +
        (n === o.today && !opened[n] ? '<span class="jfs-door-today">' + esc(T.today) + '</span>' : '') + state + '</button>';
    }

    function render(box) {
      var grid = box.querySelector('.jfs-doors');
      grid.innerHTML = order.map(doorHtml).join('');
    }

    function show(box, n) {
      var r = opened[n];
      var msg = box.querySelector('.jfs-advent-msg');
      if (r.used) {
        msg.innerHTML = '<p class="jfs-card-text">' + esc(T.opened) + ': <strong>' + esc(r.code) + '</strong> (' + esc(T.used) + ')</p>';
      } else if (r.expired) {
        msg.innerHTML = '<p class="jfs-card-text">' + esc(T.opened) + ': <strong>' + esc(r.code) + '</strong> (' + esc(T.expired) + ')</p>';
      } else {
        msg.innerHTML = couponHtml(r);
        bindCopy(msg);
      }
    }

    function open() {
      var box = card('<h3 class="jfs-advent-title">' + esc(o.title) + '</h3>' +
        '<p class="jfs-advent-help">' + esc(T.adventHelp) + '</p>' +
        '<div class="jfs-doors"></div><div class="jfs-advent-msg"></div>', 'jfs-card-advent');
      render(box);
      if (C.logged) {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', C.ajax + (C.ajax.indexOf('?') === -1 ? '?' : '&') + 'action=advent_state&ajax=1&_=' + Date.now(), true);
        xhr.onreadystatechange = function () {
          if (xhr.readyState !== 4) {
            return;
          }
          try {
            var r = JSON.parse(xhr.responseText);
            if (r && r.ok && r.opened) {
              opened = r.opened;
              render(box);
            }
          } catch (e) {}
        };
        xhr.send();
      }
      box.querySelector('.jfs-doors').addEventListener('click', function (e) {
        var d = e.target;
        while (d && d !== box && !d.getAttribute('data-day')) {
          d = d.parentNode;
        }
        if (!d || d === box) {
          return;
        }
        var n = parseInt(d.getAttribute('data-day'), 10);
        var msg = box.querySelector('.jfs-advent-msg');
        if (opened[n]) {
          show(box, n);
          return;
        }
        if (n > o.today) {
          msg.innerHTML = '<p class="jfs-card-text">' + esc(T.locked) + '</p>';
          d.className += ' jfs-nope';
          setTimeout(function () {
            d.className = d.className.replace(' jfs-nope', '');
          }, 500);
          return;
        }
        if (n < o.today && !o.past) {
          msg.innerHTML = '<p class="jfs-card-text">' + esc(T.missed) + '</p>';
          return;
        }
        if (!C.logged) {
          msg.innerHTML = loginHtml(T.login);
          return;
        }
        d.disabled = true;
        ajax('advent_open', { day: n }, function (r) {
          d.disabled = false;
          if (r.login) {
            msg.innerHTML = loginHtml(r.error);
          } else if (!r.ok) {
            msg.innerHTML = '<p class="jfs-card-text">' + esc(r.error || T.error) + '</p>';
          } else {
            opened[n] = r;
            render(box);
            show(box, n);
            if (!r.again && !reduced) {
              confetti(2);
            }
          }
        });
      });
    }
    btn.addEventListener('click', open);
  }

  /* ------------------------------------------------------------------ */

  ready(function () {
    var run = function (fn, arg, arg2) {
      try {
        fn(arg, arg2);
      } catch (e) {
        if (window.console) {
          window.console.warn('josrafechas', e);
        }
      }
    };
    if (C.favicon) {
      run(favicon, C.favicon);
    }
    if (C.badges) {
      run(badges, C.badges);
    }
    if (C.bar) {
      run(bar, C.bar);
    }
    if (C.garland) {
      run(garland, C.garland);
    }
    if (C.hat) {
      run(hat, C.hat);
    }
    if (C.frame) {
      run(frame, C.frame);
    }
    if (C.trees) {
      run(trees, C.trees, C.game || null);
    }
    if (C.advent) {
      run(advent, C.advent);
    }
    if (C.snow) {
      run(snow, C.snow);
    }
    if (C.sleigh) {
      run(sleigh, C.sleigh);
    }
    if (C.newyear) {
      run(newyear, C.newyear);
    }
  });
})();
