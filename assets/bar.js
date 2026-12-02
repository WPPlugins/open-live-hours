/* OPEN's day bar for the site widgets (spec 2026-11-30-pro-day-bar; founder 30.11.2026: a
   separate file, fetched only for a calendar professional). Paints dayBar from
   /api/v1/hours/{slug}, decides nothing (rule 3). Widgets queue [slot, dayBar, lang] on
   __openBarQ; the slot holds the sentence first, so a blocked file still shows the windows.
   Compact (founder, 30.11.2026): no title line (the label carries it), 6px, up to 300px.
   Styles inline and !important. data-bar="mono" (Wix: bar="mono"): black and white in the
   site's text colour, busy solid, free hollow (founder, 30.11.2026). */
(function () {
  var G = '#35D07F',
    B = '#CC3336';

  function z(tag, st, text) {
    var e = document.createElement(tag);
    e.setAttribute('style', st.replace(/;/g, '!important;') + '!important');
    if (text != null) e.textContent = text;
    return e;
  }

  function paint(a) {
    var slot = a[0],
      g = a[1],
      rtl = a[2] === 'he',
      mono = slot.closest && slot.closest('[data-bar="mono"],[bar="mono"]'),
      last = g.marks.length - 1,
      bar,
      track,
      i,
      p,
      n;
    /* Percent from the physical left; Hebrew runs right to left. */
    function x(from, to) {
      return (rtl ? 1 - to : from) * 100;
    }
    slot.textContent = '';
    bar = slot.appendChild(z('div', 'display:block;position:relative;height:24px;max-width:300px'));
    bar.setAttribute('role', 'img');
    bar.setAttribute('aria-label', g.label[a[2]]);
    track = bar.appendChild(
      z(
        'div',
        'display:block;position:absolute;left:0;right:0;top:4px;height:6px;border-radius:3px;overflow:hidden;background:' +
          (mono ? 'none' : 'rgba(128,128,128,.22)'),
      ),
    );
    for (i = 0; i < g.pieces.length; i++) {
      p = g.pieces[i];
      if (p.state === 'OFF') continue;
      track.appendChild(
        z(
          'i',
          'display:block;position:absolute;top:0;bottom:0;left:' +
            x(p.from, p.to) +
            '%;width:' +
            (p.to - p.from) * 100 +
            '%;' +
            (mono
              ? p.state === 'FREE'
                ? 'box-shadow:inset 0 0 0 1.5px currentColor'
                : 'background:currentColor'
              : 'background:' + (p.state === 'FREE' ? G : B)) +
            ';opacity:' +
            (p.past ? 0.3 : 1),
        ),
      );
    }
    for (i = 0; i <= last; i++) {
      p = g.marks[i];
      n = x(p.at, p.at);
      /* The two window ends hug the bar's edges; the marks between are centred. */
      bar
        .appendChild(
          z(
            'span',
            'display:block;position:absolute;top:12px;font-size:10px;line-height:1.3;opacity:.6;white-space:nowrap;font-variant-numeric:tabular-nums;' +
              (i && i < last
                ? 'left:' + n + '%;transform:translateX(-50%)'
                : n < 50
                  ? 'left:0'
                  : 'right:0'),
            p.label,
          ),
        )
        .setAttribute('dir', 'ltr');
    }
    /* Now: OPEN's live dot, with the widget's pulse. */
    if (g.now != null)
      bar.appendChild(
        z(
          'span',
          'display:block;position:absolute;top:2px;left:' +
            x(g.now, g.now) +
            '%;width:10px;height:10px;margin-left:-5px;box-sizing:border-box;border-radius:50%;' +
            (mono
              ? 'box-shadow:0 0 0 3px rgba(128,128,128,.25);background:currentColor'
              : 'border:1.5px solid #fff;box-shadow:0 0 0 3px rgba(53,208,127,.2);background:' + G),
        ),
      ).className = 'openow-d openow-p';
  }

  /* After the widget's render placed the slot, so the box's choice is seen. */
  window.__openBar = function () {
    Promise.resolve().then(function () {
      var q = window.__openBarQ || [];
      while (q.length) paint(q.shift());
    });
  };
  window.__openBar();
})();
