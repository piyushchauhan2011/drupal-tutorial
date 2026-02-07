/**
 * @file
 * Flavor theme - Custom JavaScript.
 *
 * Demonstrates how to write JavaScript in Drupal using the Behaviors pattern.
 *
 * KEY CONCEPT: Drupal Behaviors
 * ─────────────────────────────
 * Unlike jQuery's $(document).ready(), Drupal behaviors run:
 *   1. On initial page load
 *   2. Every time new content is added to the page via AJAX
 *
 * This makes behaviors compatible with BigPipe, AJAX forms, Views infinite
 * scroll, and other dynamic content loading.
 */
(function (Drupal) {
  'use strict';

  /**
   * Adds a 'loaded' class to event cards after they appear.
   *
   * @type {Drupal~behavior}
   */
  Drupal.behaviors.flavorEventCards = {
    attach: function (context, settings) {
      // context.querySelectorAll ensures we only process new elements,
      // not elements already processed in a previous behavior run.
      // The `once()` pattern in Drupal 10+ uses the once library,
      // but for simplicity we use a data attribute check here.
      var cards = context.querySelectorAll('.event-card:not([data-flavor-processed])');
      cards.forEach(function (card) {
        card.setAttribute('data-flavor-processed', 'true');

        // Add a subtle entrance animation
        card.style.opacity = '0';
        card.style.transform = 'translateY(10px)';
        card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';

        // Trigger animation after a small delay
        setTimeout(function () {
          card.style.opacity = '1';
          card.style.transform = 'translateY(0)';
        }, 100);
      });
    },

    // The detach method runs when content is removed from the page.
    // Useful for cleanup (removing event listeners, etc.)
    detach: function (context, settings, trigger) {
      // Cleanup logic would go here if needed
    }
  };

  /**
   * Adds a "back to top" scroll behavior.
   *
   * @type {Drupal~behavior}
   */
  Drupal.behaviors.flavorScrollToTop = {
    attach: function (context) {
      // Only run on the full document, not AJAX fragments
      if (context !== document) {
        return;
      }

      // Check if button already exists
      if (document.getElementById('flavor-scroll-top')) {
        return;
      }

      var btn = document.createElement('button');
      btn.id = 'flavor-scroll-top';
      btn.innerHTML = '&uarr;';
      btn.setAttribute('aria-label', Drupal.t('Back to top'));
      btn.style.cssText = 'position:fixed;bottom:2rem;right:2rem;width:48px;height:48px;' +
        'border-radius:50%;border:none;background:#2563eb;color:#fff;font-size:1.2rem;' +
        'cursor:pointer;opacity:0;transition:opacity 0.3s;z-index:1000;display:flex;' +
        'align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,0.15);';

      document.body.appendChild(btn);

      btn.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });

      window.addEventListener('scroll', function () {
        btn.style.opacity = window.scrollY > 300 ? '1' : '0';
        btn.style.pointerEvents = window.scrollY > 300 ? 'auto' : 'none';
      });
    }
  };

})(Drupal);
