/**
 * @file
 * Flavor theme — Main TypeScript entry point.
 *
 * TYPESCRIPT IN DRUPAL THEMES:
 * ────────────────────────────
 * This file is compiled by esbuild into js/flavor.js (IIFE format).
 * esbuild bundles all imports (including lodash) into one file.
 *
 * BUILD: pnpm run build:ts
 * WATCH: pnpm run watch:ts
 *
 * WHY TYPESCRIPT?
 * - Type safety catches bugs at compile time, not runtime
 * - Better IDE support (autocomplete, hover docs, refactoring)
 * - Modern syntax (classes, interfaces, generics)
 * - Lodash types give you autocomplete for every method
 *
 * WHY ESBUILD?
 * - Extremely fast bundler (10-100x faster than webpack)
 * - Bundles node_modules (lodash) into a single browser-ready file
 * - Tree-shaking removes unused code
 * - Source maps for debugging
 */

import { debounce, throttle, uniqueId, escape as escapeHtml } from 'lodash';
import type { DrupalBehavior, DrupalSettings } from './types';

// ─── Event Card Entrance Animation ──────────────────────────────────────────

/**
 * Animates event cards into view when they appear.
 *
 * LODASH USAGE: uniqueId() generates a unique ID for each card
 * to track processing state without using data attributes.
 *
 * DRUPAL BEHAVIOR PATTERN:
 * - attach() runs on page load AND every AJAX content insert
 * - detach() runs when content is removed (cleanup)
 * - context is the DOM element that was just added
 */
const flavorEventCards: DrupalBehavior = {
  attach(context: HTMLElement | Document): void {
    const cards = (context === document ? context : context)
      .querySelectorAll<HTMLElement>('.event-card:not([data-flavor-id])');

    cards.forEach((card: HTMLElement) => {
      // Use lodash's uniqueId to generate a tracking ID
      const id: string = uniqueId('flavor-card-');
      card.setAttribute('data-flavor-id', id);

      // Add animation classes
      card.classList.add('flavor-animate-in');

      // Trigger entrance animation after a brief delay
      requestAnimationFrame(() => {
        setTimeout(() => {
          card.classList.add('flavor-animate-in--visible');
        }, 100);
      });
    });
  },

  detach(context: HTMLElement | Document, _settings: DrupalSettings, trigger: string): void {
    if (trigger === 'unload') {
      const cards = context.querySelectorAll<HTMLElement>('[data-flavor-id]');
      cards.forEach((card: HTMLElement) => {
        card.removeAttribute('data-flavor-id');
        card.classList.remove('flavor-animate-in', 'flavor-animate-in--visible');
      });
    }
  },
};

// ─── Back-to-Top Button ─────────────────────────────────────────────────────

/**
 * Creates a floating "back to top" button that appears on scroll.
 *
 * LODASH USAGE: throttle() limits how often the scroll handler fires.
 * Without throttle, the scroll event fires ~60 times per second,
 * which is wasteful. Throttle limits it to once every 150ms.
 *
 * THROTTLE vs DEBOUNCE (both from lodash):
 * ┌────────────┬───────────────────────────────────────────┐
 * │ throttle   │ Runs at most once per N ms (steady drip)  │
 * │ debounce   │ Runs N ms after the LAST call (wait done) │
 * ├────────────┼───────────────────────────────────────────┤
 * │ Use for:   │ Scroll, resize, mousemove                 │
 * │ Use for:   │ Search input, form validation, API calls  │
 * └────────────┴───────────────────────────────────────────┘
 */
const flavorScrollToTop: DrupalBehavior = {
  attach(context: HTMLElement | Document): void {
    // Only run on the full document, not AJAX fragments
    if (context !== document) return;

    // Don't create duplicate buttons
    if (document.getElementById('flavor-scroll-top')) return;

    const btn: HTMLButtonElement = document.createElement('button');
    btn.id = 'flavor-scroll-top';
    btn.innerHTML = '&uarr;';
    btn.setAttribute('aria-label', Drupal.t('Back to top'));
    btn.style.cssText = [
      'position:fixed', 'bottom:2rem', 'right:2rem',
      'width:48px', 'height:48px', 'border-radius:50%',
      'border:none', 'background:#2563eb', 'color:#fff',
      'font-size:1.2rem', 'cursor:pointer', 'opacity:0',
      'transition:opacity 0.3s', 'z-index:1000',
      'display:flex', 'align-items:center', 'justify-content:center',
      'box-shadow:0 2px 8px rgba(0,0,0,0.15)', 'pointer-events:none',
    ].join(';');

    document.body.appendChild(btn);

    btn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // LODASH: throttle the scroll handler to run at most once per 150ms
    const handleScroll = throttle((): void => {
      const visible: boolean = window.scrollY > 300;
      btn.style.opacity = visible ? '1' : '0';
      btn.style.pointerEvents = visible ? 'auto' : 'none';
    }, 150);

    window.addEventListener('scroll', handleScroll, { passive: true });
  },
};

// ─── Block Content Enhancer ─────────────────────────────────────────────────

/**
 * Enhances sidebar blocks with dynamic behavior.
 *
 * LODASH USAGE: escapeHtml() safely escapes HTML entities.
 * This is important when inserting user-generated content into the DOM.
 */
const flavorBlockEnhancer: DrupalBehavior = {
  attach(context: HTMLElement | Document): void {
    const blocks = context.querySelectorAll<HTMLElement>(
      '.layout-sidebar-first .block:not([data-flavor-enhanced])'
    );

    blocks.forEach((block: HTMLElement) => {
      block.setAttribute('data-flavor-enhanced', 'true');

      // Add collapse/expand toggle to block titles
      const title: HTMLElement | null = block.querySelector('h2');
      if (!title) return;

      const content: HTMLElement | null = block.querySelector('.block__content, .content');
      if (!content) return;

      title.style.cursor = 'pointer';
      title.setAttribute('role', 'button');
      title.setAttribute('aria-expanded', 'true');
      title.setAttribute('tabindex', '0');

      // Use lodash escapeHtml for safe title text in aria-label
      const safeTitle: string = escapeHtml(title.textContent || 'Block');
      title.setAttribute('aria-label', `Toggle ${safeTitle}`);

      const toggleBlock = (): void => {
        const isExpanded: boolean = title.getAttribute('aria-expanded') === 'true';
        title.setAttribute('aria-expanded', String(!isExpanded));
        content.style.display = isExpanded ? 'none' : '';
      };

      title.addEventListener('click', toggleBlock);
      title.addEventListener('keydown', (e: KeyboardEvent) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          toggleBlock();
        }
      });
    });
  },
};

// ─── Search Debouncer (example of debounce) ─────────────────────────────────

/**
 * Demonstrates lodash debounce on a search input, if present.
 *
 * LODASH USAGE: debounce() waits until the user STOPS typing for 300ms
 * before executing. This prevents firing an API call on every keystroke.
 */
const flavorSearchDebounce: DrupalBehavior = {
  attach(context: HTMLElement | Document): void {
    const inputs = context.querySelectorAll<HTMLInputElement>(
      'input[data-flavor-search]:not([data-flavor-debounced])'
    );

    inputs.forEach((input: HTMLInputElement) => {
      input.setAttribute('data-flavor-debounced', 'true');

      // LODASH: debounce waits 300ms after the LAST keystroke
      const handleSearch = debounce((value: string): void => {
        console.log(`[Flavor] Search query: "${value}"`);
        // In a real app, this would call an API or filter results
      }, 300);

      input.addEventListener('input', () => {
        handleSearch(input.value);
      });
    });
  },
};

// ─── Register all behaviors with Drupal ─────────────────────────────────────

/**
 * REGISTERING BEHAVIORS:
 * Drupal.behaviors is a global object. Each key is a behavior name,
 * and the value is an object with attach() and optionally detach().
 *
 * Drupal automatically calls attach() on page load and after AJAX.
 */
Drupal.behaviors.flavorEventCards = flavorEventCards;
Drupal.behaviors.flavorScrollToTop = flavorScrollToTop;
Drupal.behaviors.flavorBlockEnhancer = flavorBlockEnhancer;
Drupal.behaviors.flavorSearchDebounce = flavorSearchDebounce;
