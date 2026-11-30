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

    var toggle = section.querySelector('[data-foundation-inkfire-wall-toggle]');
    if (toggle) {
      toggle.addEventListener('click', function () {
        var paused = section.classList.toggle('is-wall-paused');
        toggle.setAttribute('aria-pressed', paused ? 'true' : 'false');
      });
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
