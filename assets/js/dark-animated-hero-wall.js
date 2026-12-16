/**
 * Dark Animated Hero: work wall controls.
 * - Pause motion button (aria-pressed), WCAG 2.2.2.
 * - Pauses the CSS animation while the hero is off screen, to save CPU.
 * Hover and focus pausing and reduced motion are handled in CSS.
 */
(function () {
  'use strict';

  function init(section) {
    if (!section || section.dataset.foundationInkfireWallReady === '1') return;
    section.dataset.foundationInkfireWallReady = '1';

    var wall = section.querySelector('[data-foundation-inkfire-wall]');
    if (wall) {
      wall.addEventListener('mousedown', function (event) {
        // Keep focus out of the decorative wall while preserving normal link clicks.
        if (event.button === 0 && event.target.closest('a.foundation-inkfire-wall__tile')) {
          event.preventDefault();
        }
      });
    }

    var toggle = section.querySelector('[data-foundation-inkfire-wall-toggle]');
    if (toggle) {
      toggle.addEventListener('click', function () {
        var paused = section.classList.toggle('is-wall-paused');
        toggle.setAttribute('aria-pressed', paused ? 'true' : 'false');
      });
    }

    // Desktop: line Pause motion up with the awards pill (same vertical centre).
    var pill = section.querySelector('.foundation-inkfire-recognition');
    if (pill && toggle) {
      var desktop = window.matchMedia('(min-width: 1025px)');
      var syncPill = function () {
        if (!desktop.matches) {
          section.classList.remove('has-award-pill');
          return;
        }
        var s = section.getBoundingClientRect();
        var r = pill.getBoundingClientRect();
        section.style.setProperty('--foundation-inkfire-award-pill-center', (s.bottom - (r.top + r.bottom) / 2) + 'px');
        section.classList.add('has-award-pill');
      };
      syncPill();
      if ('ResizeObserver' in window) {
        new ResizeObserver(syncPill).observe(section);
      }
      window.addEventListener('resize', syncPill);
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(syncPill);
      }
    }

    if ('IntersectionObserver' in window) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          section.classList.toggle('is-wall-offscreen', !entry.isIntersecting);
        });
      }, { threshold: 0 });
      observer.observe(section);
    }
  }

  function initAll(root) {
    (root || document).querySelectorAll('.foundation-inkfire-splash--work-wall').forEach(init);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { initAll(document); });
  } else {
    initAll(document);
  }

  // Elementor editor: re-run when the widget re-renders.
  window.addEventListener('elementor/frontend/init', function () {
    if (!window.elementorFrontend || !window.elementorFrontend.hooks) return;
    window.elementorFrontend.hooks.addAction('frontend/element_ready/foundation-dark-animated-hero.default', function ($scope) {
      var el = $scope && $scope[0] ? $scope[0] : null;
      if (el) initAll(el);
    });
  });
})();
