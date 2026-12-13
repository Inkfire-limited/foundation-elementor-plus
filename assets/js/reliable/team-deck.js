(function () {
  'use strict';
  window.FoundationWidgets.register('team-deck', '[data-foundation-team-deck]', function (root, life) {
    const deck = root.querySelector('[data-deck]');
    if (!deck) return false;

    const cards = Array.from(deck.querySelectorAll('[data-deck-card]'));
    const chips = Array.from(root.querySelectorAll('[data-deck-go]'));
    const nextBtn = root.querySelector('[data-deck-next]');
    const pauseBtn = root.querySelector('[data-deck-pause]');
    const status = root.querySelector('[data-deck-status]');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const order = cards.map((_, i) => i); // order[0] is the top card
    const interval = Math.max(4000, parseInt(root.getAttribute('data-interval'), 10) || 6000);
    let busy = false;
    let hover = false;
    let inView = false;
    let stopped = reduce || root.getAttribute('data-auto') !== 'true';
    let timer = null;

    if (cards.length < 2) return;

    function paint(announce) {
      order.forEach((cardIndex, pos) => {
        const card = cards[cardIndex];
        card.setAttribute('data-pos', String(pos));
        if (pos === 0) {
          card.removeAttribute('aria-hidden');
          card.inert = false;
          card.removeAttribute('inert');
        } else {
          card.setAttribute('aria-hidden', 'true');
          card.inert = true;
          card.setAttribute('inert', '');
        }
      });
      chips.forEach((chip) => chip.setAttribute('aria-pressed', String(+chip.getAttribute('data-deck-go') === order[0])));
      if (announce && status) status.textContent = cards[order[0]].getAttribute('aria-label') || '';
    }

    function next(announce) {
      if (busy) return;
      const top = cards[order[0]];
      if (reduce) { order.push(order.shift()); paint(announce); return; }
      busy = true;
      top.classList.add('is-leaving');
      life.timeout(() => {
        top.classList.remove('is-leaving');
        order.push(order.shift());
        paint(announce);
        busy = false;
      }, 420);
    }

    function goTo(target) {
      if (order[0] === target) return;
      const steps = order.indexOf(target);
      if (reduce) {
        for (let i = 0; i < steps; i++) order.push(order.shift());
        paint(true);
        return;
      }
      let i = 0;
      (function step() {
        if (i++ < steps) { next(i === steps); life.timeout(step, 460); }
      })();
    }

    function stopAuto() {
      stopped = true;
      if (timer) { window.clearInterval(timer); timer = null; }
      if (pauseBtn) {
        pauseBtn.setAttribute('aria-pressed', 'true');
        const text = pauseBtn.querySelector('.foundation-team-deck__pause-text');
        if (text) text.textContent = pauseBtn.getAttribute('data-play-text') || text.textContent;
      }
    }

    function startAuto() {
      if (reduce) return;
      stopped = false;
      if (pauseBtn) {
        pauseBtn.setAttribute('aria-pressed', 'false');
        const text = pauseBtn.querySelector('.foundation-team-deck__pause-text');
        if (text) text.textContent = pauseBtn.getAttribute('data-pause-text') || text.textContent;
      }
      if (!timer) {
        timer = window.setInterval(() => {
          // Focus on the Play/Pause button itself must not hold the shuffle.
          const active = document.activeElement;
          const focusInside = root.contains(active) && active !== document.body && active !== pauseBtn;
          if (!stopped && inView && !hover && !focusInside && !document.hidden) next(false);
        }, interval);
        life.cleanup(() => { if (timer) window.clearInterval(timer); timer = null; });
      }
    }

    paint(false);

    cards.forEach((card, i) => {
      life.listen(card, 'click', (event) => {
        if (event.target.closest('a')) return;
        stopAuto();
        if (order[0] !== i) goTo(i); else next(true);
      });
    });
    chips.forEach((chip) => life.listen(chip, 'click', () => { stopAuto(); goTo(+chip.getAttribute('data-deck-go')); }));
    life.listen(nextBtn, 'click', () => { stopAuto(); next(true); });
    life.listen(pauseBtn, 'click', () => {
      if (stopped) {
        startAuto();
        if (!reduce) next(false); // show the next person straight away
      } else {
        stopAuto();
      }
    });
    // Mouse only: a tap on a phone fires mouseenter but never mouseleave.
    life.listen(deck, 'pointerenter', (event) => { if (event.pointerType === 'mouse') hover = true; });
    life.listen(deck, 'pointerleave', () => { hover = false; });

    if ('IntersectionObserver' in window) {
      life.observe(IntersectionObserver, deck, (entries) => { inView = entries[0].isIntersecting; }, { threshold: 0.4 });
    } else {
      inView = true;
    }
    if (!stopped) startAuto(); else stopAuto();
  });
})();
