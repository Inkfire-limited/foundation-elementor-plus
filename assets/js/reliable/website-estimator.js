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

    life.listen(root, 'input', calc);
    life.listen(root, 'change', calc);
    life.listen(root, 'submit', (e) => e.preventDefault());
    calc();
  });
})();
