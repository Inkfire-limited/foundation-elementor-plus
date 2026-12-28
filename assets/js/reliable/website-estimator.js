(function () {
  'use strict';
  window.FoundationWidgets.register('website-estimator', '[data-foundation-website-estimator]', function (root, life) {
    let config;
    try { config = JSON.parse(root.getAttribute('data-foundation-website-estimator') || '{}'); } catch (_) { return false; }
    const prices = config.prices || {};
    const text = config.text || {};
    const extras = config.extras || [];
    const plans = config.plans || [];

    const range = root.querySelector('input[type="range"]');
    const out = root.querySelector('[data-fwe-pages-out]');
    const totalEl = root.querySelector('[data-fwe-total]');
    const monthlyEl = root.querySelector('[data-fwe-monthly]');
    const listEl = root.querySelector('[data-fwe-breakdown]');
    const hosting = root.querySelector('select[name="hosting"]');
    const send = root.querySelector('[data-fwe-send]');
    const baseHref = send ? send.getAttribute('href') : '';
    if (!range || !totalEl || !listEl) return false;

    const fmt = (n) => {
      const whole = Math.round(n * 100) % 100 === 0;
      return new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP', minimumFractionDigits: whole ? 0 : 2, maximumFractionDigits: whole ? 0 : 2 }).format(n);
    };
    const fill = (tpl, values) => String(tpl || '').replace(/\{(\w+)\}/g, (m, k) => (k in values ? values[k] : m));

    function calc() {
      const checked = root.querySelector('input[name="build"]:checked');
      const build = checked ? checked.value : 'bespoke';
      const pages = parseInt(range.value, 10) || 1;
      const min = parseInt(range.min, 10) || 1;
      const max = parseInt(range.max, 10) || 30;
      const rows = [[text.platform, prices.platform]];
      if (build === 'bespoke') {
        rows.push([fill(text.design, { pages: pages, price: fmt(prices.design) }), pages * prices.design]);
        rows.push([fill(text.dev, { pages: pages, price: fmt(prices.dev) }), pages * prices.dev]);
      } else {
        rows.push([fill(text.dev, { pages: pages, price: fmt(prices.small) }), pages * prices.small]);
      }
      const picked = [];
      extras.forEach((x) => {
        const box = root.querySelector('#' + CSS.escape(x.id));
        if (box && box.checked) { rows.push([x.row, x.price]); picked.push(x.id); }
      });
      const total = rows.reduce((sum, r) => sum + r[1], 0);
      const monthly = hosting ? (plans[parseInt(hosting.value, 10)] || 0) : 0;

      if (out) { out.value = pages; out.textContent = pages; }
      range.style.setProperty('--fill', ((pages - min) / Math.max(1, max - min) * 100) + '%');
      totalEl.textContent = fmt(total);
      if (pillTotal) pillTotal.textContent = fmt(total);
      if (pillLong) pillLong.textContent = fill(config.float.text, { pages: pages, type: build === 'small' ? config.float.small : config.float.bespoke });
      if (monthlyEl) monthlyEl.textContent = monthly ? fill(text.monthly, { price: fmt(monthly) }) : text.noMonthly;

      listEl.textContent = '';
      rows.forEach((r) => {
        const li = document.createElement('li');
        const a = document.createElement('span'); a.textContent = r[0];
        const b = document.createElement('span'); b.textContent = fmt(r[1]);
        li.append(a, b); listEl.appendChild(li);
      });

      if (send && baseHref && baseHref !== '#') {
        try {
          const url = new URL(baseHref, window.location.href);
          url.searchParams.set('route', 'web-' + ( 'small' === build ? 'basic' : build ));
          url.searchParams.set('pages', String(pages));
          if (picked.length) url.searchParams.set('extras', picked.map((id) => id.replace(/^.*-x/, '')).join(','));
          else url.searchParams.delete('extras');
          if (hosting) url.searchParams.set('hosting', hosting.value);
          send.setAttribute('href', url.toString());
        } catch (_) { /* keep the plain link */ }
      }
    }

    // Floating price pill: a copy of the widget's <template>, moved to <body> so no
    // transformed or blurred ancestor (stack cards) traps position: fixed.
    let pill = null, pillTotal = null, pillLong = null;
    const tpl = config.float && root.parentElement ? root.parentElement.querySelector('template[data-fwe-float-template]') : null;
    if (tpl && tpl.content && !document.body.classList.contains('elementor-editor-active')) {
      pill = tpl.content.firstElementChild ? tpl.content.firstElementChild.cloneNode(true) : null;
    }
    if (pill) {
      pillTotal = pill.querySelector('[data-fwe-float-total]');
      pillLong = pill.querySelector('[data-fwe-float-long]');
      document.body.appendChild(pill);
      life.cleanup(() => pill.remove());
      let watched = [root];
      try { if (config.float.hideOn) watched = watched.concat(Array.from(document.querySelectorAll(config.float.hideOn))); } catch (_) { /* bad selector: estimator only */ }
      // An element counts as on screen only where it is not covered by another
      // (a pinned stack card under the next one does not count).
      const onScreen = (el) => {
        const r = el.getBoundingClientRect();
        const top = Math.max(0, r.top), bottom = Math.min(window.innerHeight, r.bottom);
        const left = Math.max(0, r.left), right = Math.min(window.innerWidth, r.right);
        if (bottom - top < 1 || right - left < 1) return false;
        const x = (left + right) / 2;
        for (const y of [top + 2, (top + bottom) / 2, bottom - 2]) {
          const hit = document.elementFromPoint(x, y);
          if (hit && !pill.contains(hit) && (el === hit || el.contains(hit) || hit.contains(el))) return true;
        }
        return false;
      };
      let frame = 0;
      const update = () => {
        frame = 0;
        const show = !watched.some(onScreen);
        pill.classList.toggle('is-visible', show);
        if (show) pill.removeAttribute('inert'); else pill.setAttribute('inert', '');
      };
      const queue = () => { if (!frame) frame = window.requestAnimationFrame(update); };
      pill.setAttribute('inert', '');
      life.listen(window, 'scroll', queue, { passive: true });
      life.listen(window, 'resize', queue);
      life.cleanup(() => { if (frame) window.cancelAnimationFrame(frame); });
      window.setTimeout(queue, 300);
    }

    life.listen(root, 'input', calc);
    life.listen(root, 'change', calc);
    life.listen(root, 'submit', (e) => e.preventDefault());
    calc();
  });
})();
