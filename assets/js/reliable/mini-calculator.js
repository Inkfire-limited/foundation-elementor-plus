(function () {
  'use strict';
  window.FoundationWidgets.register('mini-calculator', '[data-foundation-mini-calc]', function (root, life) {
    let config;
    try { config = JSON.parse(root.getAttribute('data-foundation-mini-calc') || '{}'); } catch (_) { return false; }
    const text = config.text || {};
    const totalEl = root.querySelector('[data-fmc-total]');
    const subEl = root.querySelector('[data-fmc-monthly]');
    const linesEl = root.querySelector('[data-fmc-lines]');
    const send = root.querySelector('[data-fmc-send]');
    const baseHref = send ? send.getAttribute('href') : '';
    if (!totalEl || !linesEl) return false;

    const fmt = (n) => {
      const whole = Math.round(n * 100) % 100 === 0;
      return new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP', minimumFractionDigits: whole ? 0 : 2, maximumFractionDigits: whole ? 0 : 2 }).format(n);
    };
    const clampCount = (input) => {
      const lo = parseInt(input.min, 10) || 0;
      const hi = parseInt(input.max, 10);
      let n = parseInt(input.value, 10);
      if (isNaN(n)) n = lo;
      return Math.max(lo, isNaN(hi) ? n : Math.min(hi, n));
    };

    // Stepper buttons.
    root.querySelectorAll('[data-fmc-step]').forEach((btn) => {
      life.listen(btn, 'click', () => {
        const input = btn.parentElement.querySelector('input[type="number"]');
        if (!input) return;
        input.value = clampCount({ min: input.min, max: input.max, value: String((parseInt(input.value, 10) || 0) + parseInt(btn.getAttribute('data-fmc-step'), 10)) });
        calc();
      });
    });

    let pillTotal = null;
    let lastTotal = null;
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function calc() {
      const f = root.querySelector('input[data-freq]:checked');
      const freq = f ? f.value : 'once';
      let once = 0, month = 0;
      const lines = [];
      const add = (label, amount, per) => {
        if (!amount) return;
        if (per === 'month') month += amount; else once += amount;
        lines.push([label, amount, per]);
      };
      const perOf = (el, fallback) => {
        const p = el.getAttribute('data-per') || fallback;
        return p === 'freq' ? freq : p;
      };
      root.querySelectorAll('input[data-price]:checked').forEach((i) => {
        add(i.getAttribute('data-label'), parseFloat(i.getAttribute('data-price')), perOf(i, 'once'));
      });
      root.querySelectorAll('input[type="number"][data-price]').forEach((i) => {
        const n = clampCount(i);
        const price = parseFloat(i.getAttribute('data-price'));
        if (n) add(i.getAttribute('data-label') + ', ' + n + ' × ' + fmt(price), n * price, perOf(i, 'once'));
      });
      const rate = root.querySelector('input[data-rate]:checked');
      const hours = root.querySelector('input[data-hours]:checked');
      if (rate && hours) {
        const r = parseFloat(rate.getAttribute('data-rate'));
        const h = parseInt(hours.getAttribute('data-hours'), 10) || 1;
        add(rate.getAttribute('data-label') + ', ' + h + ' hours × ' + fmt(r), r * h, perOf(hours, 'month'));
      }

      const monthHeadline = !once && month;
      const total = (config.from ? (text.from || 'From') + ' ' : '') + fmt(monthHeadline ? month : once) + (monthHeadline ? ' ' + (text.monthSuffix || 'a month') : '');
      totalEl.textContent = total;
      if (pillTotal) pillTotal.textContent = total;
      if (subEl) {
        subEl.textContent = once && month
          ? String(text.plusMonthly || '+ {price} a month').replace('{price}', fmt(month))
          : (once ? (text.oneOff || '') : (month ? (text.monthOnly || '') : ''));
      }

      linesEl.textContent = '';
      lines.forEach((l) => {
        const li = document.createElement('li');
        const a = document.createElement('span'); a.textContent = l[0];
        const b = document.createElement('span'); b.textContent = fmt(l[1]) + (l[2] === 'month' ? '/mo' : '');
        li.append(a, b); linesEl.appendChild(li);
      });

      if (lastTotal !== null && lastTotal !== once + month && !reduceMotion) {
        totalEl.classList.remove('is-bump'); void totalEl.offsetWidth; totalEl.classList.add('is-bump');
      }
      lastTotal = once + month;

      if (send && baseHref && baseHref.charAt(0) !== '#') {
        try {
          const url = new URL(baseHref, window.location.href);
          if (config.route) url.searchParams.set('route', config.route);
          if (config.service) url.searchParams.set('service', config.service);
          url.searchParams.set('choices', lines.map((l) => l[0]).join('; '));
          if (once) url.searchParams.set('once', String(once)); else url.searchParams.delete('once');
          if (month) url.searchParams.set('monthly', String(month)); else url.searchParams.delete('monthly');
          send.setAttribute('href', url.toString());
        } catch (_) { /* keep the plain link */ }
      }
    }

    // Floating price pill: a copy of the widget's <template>, moved to <body> so no
    // transformed or blurred ancestor (stack cards) traps position: fixed.
    let pill = null;
    const tpl = config.float && root.parentElement ? root.parentElement.querySelector('template[data-fwe-float-template]') : null;
    if (tpl && tpl.content && !document.body.classList.contains('elementor-editor-active')) {
      pill = tpl.content.firstElementChild ? tpl.content.firstElementChild.cloneNode(true) : null;
    }
    if (pill) {
      pillTotal = pill.querySelector('[data-fwe-float-total]');
      document.body.appendChild(pill);
      life.cleanup(() => pill.remove());
      let watched = [root];
      try { if (config.float.hideOn) watched = watched.concat(Array.from(document.querySelectorAll(config.float.hideOn))); } catch (_) { /* bad selector: calculator only */ }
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
