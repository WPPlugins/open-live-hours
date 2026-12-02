/* OPEN live hours for WordPress (plugin open-live-hours). GPLv2 or later.
   GENERATED from apps/web/public/embed.js by scripts/wordpress/sync-hours.py;
   do not edit by hand. The agreement test is apps/web/src/lib/wordpressHours.test.ts.
   Differences: the guard, the container ([data-open-wp]) and its done-marker,
   the style id, the credit line (only with data-credit="1"), and the day bar's
   script (bar.js from this plugin's own folder, never from openow.app). */
(function () {
  if (window.__openWpHours) return;
  window.__openWpHours = 1;
  var H = 'https://openow.app',
    /* The plugin's own bar.js, beside this file. */
    B = ((document.currentScript && document.currentScript.src) || '').replace(
      /hours\.js(\?[^#]*)?$/,
      'bar.js$1',
    ),
    P = /^[a-z0-9-]{1,120}$/,
    W = {
      he: {
        l: '\u05db\u05dc \u05d4\u05e9\u05e2\u05d5\u05ea',
        n: '\u05e2\u05d3\u05db\u05d5\u05df \u05de\u05d1\u05d9\u05ea \u05d4\u05e2\u05e1\u05e7',
        p: '\u05de\u05d1\u05e6\u05e2',
      },
      en: {
        l: 'All hours',
        n: 'Update from the business',
        p: 'Offer',
      },
    },
    TONE = { open: '#35D07F', closing: '#D48E00', closed: '#CC3336', unknown: '#9AA8A3' },
    R = false;
  try {
    R = /^(reload|back_forward)$/.test(performance.getEntriesByType('navigation')[0].type);
  } catch (e) {}
  var css =
    '.openow-h{display:block!important;margin:0!important;padding:0!important;border:0!important;background:none!important;line-height:1.7!important;text-align:start!important;max-width:none!important}' +
    '.openow-h *{margin:0!important;padding:0!important;border:0!important;background:none!important;box-shadow:none!important;text-transform:none!important;float:none!important;width:auto!important;min-height:0!important}' +
    '.openow-s,.openow-r{display:flex!important;align-items:center!important;white-space:nowrap!important}' +
    '.openow-s{gap:.55em!important;font-weight:700!important}.openow-r{gap:1.1em!important}.openow-r>span:first-child{min-width:3.4em!important}' +
    '.openow-o{opacity:.85}.openow-t{font-weight:700!important}.openow-n{white-space:normal!important}' +
    '.openow-w>summary{display:block!important;cursor:pointer;list-style:none!important;font-size:.85em!important;opacity:.7}.openow-w>summary::-webkit-details-marker{display:none}.openow-w>summary::after{content:" \\25BE"}.openow-w[open]>summary::after{content:" \\25B4"}' +
    '.openow-d{position:relative!important;display:inline-block!important;flex:none!important;width:8px!important;height:8px!important;border-radius:50%!important}' +
    '.openow-p::after{content:"";position:absolute;inset:0;border-radius:50%;background:inherit;animation:openow-p 2s ease-out infinite}' +
    '@keyframes openow-p{0%{transform:scale(1);opacity:.6}80%,100%{transform:scale(2.6);opacity:0}}' +
    '@media (prefers-reduced-motion:reduce){.openow-p::after{animation:none!important;opacity:0!important}}' +
    ".openow-c{display:inline-block!important;margin-top:4px!important;font:500 10.5px/1.4 system-ui,-apple-system,'Segoe UI',sans-serif!important;letter-spacing:.2px!important;color:inherit!important;opacity:.45!important;text-decoration:none!important}";

  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    return e;
  }

  function render(box, d, lang) {
    var w = W[lang],
      root = el('div', 'openow-h'),
      s = el('div', 'openow-s'),
      dot = el('span', 'openow-d' + (d.tone === 'open' || d.tone === 'closing' ? ' openow-p' : '')),
      i,
      g,
      r,
      t;
    root.dir = lang === 'he' ? 'rtl' : 'ltr';
    root.lang = lang;
    dot.style.setProperty('background', TONE[d.tone] || TONE.unknown, 'important');
    s.appendChild(dot);
    s.appendChild(el('span', '', d.label[lang]));
    root.appendChild(s);
    /* A calendar's day bar: its sentence now; bar.js (fetched once, only for a calendar)
       paints the bar over it from the data's geometry. Blocked, the sentence stays. */
    g = d.calendar && d.dayBar;
    if (g) {
      (window.__openBarQ = window.__openBarQ || []).push([
        root.appendChild(el('div', 'openow-n openow-a', g.label[lang])),
        g,
        lang,
      ]);
      if (window.__openBar) window.__openBar();
      else if (!window.__openBarS && B) {
        window.__openBarS = r = el('script');
        r.src = B;
        (document.head || document.documentElement).appendChild(r);
      }
    }
    /* The week, grouped by the server: open rows, or with data-week="fold" folded under
       one line that a refresh keeps as the visitor left it (founder, 30.11.2026). */
    g = d.weekRows && d.weekRows[lang];
    if (g && g.length) {
      s = root;
      if (box.getAttribute('data-week') === 'fold') {
        t = box.querySelector('.openow-w');
        s = root.appendChild(el('details', 'openow-w'));
        s.open = !!(t && t.open);
        s.appendChild(el('summary', '', w.l));
      }
      for (i = 0; i < g.length; i++) {
        r = el('div', 'openow-r ' + (g[i].today ? 'openow-t' : 'openow-o'));
        r.appendChild(el('span', '', g[i].days));
        t = el('span', '', g[i].value);
        if (!g[i].closed) t.dir = 'ltr';
        r.appendChild(t);
        s.appendChild(r);
      }
    }
    if (d.note) {
      r = el('div', 'openow-n');
      r.appendChild(el('b', '', (d.note.kind === 'PROMO' ? w.p : w.n) + ': '));
      r.appendChild(document.createTextNode(d.note.text));
      root.appendChild(r);
    }
    if (box.getAttribute('data-credit') === '1') {
      t = el('a', 'openow-c', 'live via OPEN');
      /* Inline and !important: a site's own link rules (even !important ones) cannot reach it. */
      t.setAttribute(
        'style',
        "font:500 10.5px/1.4 system-ui,-apple-system,'Segoe UI',sans-serif!important;letter-spacing:.2px!important;color:inherit!important;opacity:.45!important;text-decoration:none!important;text-transform:none!important;display:inline-block!important;margin-top:4px!important",
      );
      t.href = d.url[lang];
      t.dir = 'ltr';
      t.target = '_blank';
      root.appendChild(el('div', '')).appendChild(t);
    }
    box.innerHTML = '';
    box.appendChild(root);
  }

  /* One count per widget per page arrival (DECISIONS a65): not on a reload or a return,
     and only when it is first seen. Carries the slug alone. */
  function count(box, slug) {
    if (R) return;
    function send() {
      try {
        navigator.sendBeacon(H + '/api/embed-view', slug);
      } catch (e) {}
    }
    if (!window.IntersectionObserver) return send();
    var io = new IntersectionObserver(function (es) {
      for (var i = 0; i < es.length; i++)
        if (es[i].isIntersecting) {
          io.disconnect();
          return send();
        }
    });
    io.observe(box);
  }

  function load(box, slug, lang, first) {
    try {
      fetch(H + '/api/v1/hours/' + slug)
        .then(function (r) {
          return r.ok ? r.json() : null;
        })
        .then(function (d) {
          if (!d || !d.label) return;
          render(box, d, lang);
          if (first) count(box, slug);
        })
        .catch(function () {});
    } catch (e) {}
  }

  function scan() {
    var els = document.querySelectorAll('[data-open-wp]:not([data-open-wp-done])'),
      i,
      b,
      s,
      l;
    for (i = 0; i < els.length; i++) {
      b = els[i];
      b.setAttribute('data-open-wp-done', '1');
      s = b.getAttribute('data-open-wp');
      if (!P.test(s)) continue;
      l = b.getAttribute('data-lang') === 'en' ? 'en' : 'he';
      load(b, s, l, true);
      (function (b, s, l) {
        setInterval(function () {
          load(b, s, l, false);
        }, 60000);
      })(b, s, l);
    }
  }
  if (!document.getElementById('openow-wp-style')) {
    var st = el('style', '', css);
    st.id = 'openow-wp-style';
    (document.head || document.documentElement).appendChild(st);
  }
  scan();
  if (window.MutationObserver)
    new MutationObserver(scan).observe(document, { childList: true, subtree: true });
})();
