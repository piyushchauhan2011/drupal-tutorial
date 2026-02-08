/**
 * @file
 * TypeScript type declarations for Drupal's global objects.
 *
 * TYPESCRIPT IN DRUPAL THEMES:
 * ────────────────────────────
 * Drupal adds global objects (Drupal, drupalSettings) that TypeScript
 * doesn't know about. We declare their types here so we get:
 * - Autocomplete in the IDE
 * - Type checking (catch bugs before runtime)
 * - Documentation on hover
 *
 * DECLARING GLOBALS:
 * Use `declare global { }` to add types to the window/global scope.
 * This tells TypeScript "these exist at runtime, trust me."
 */

/** Drupal behavior definition. */
export interface DrupalBehavior {
  attach: (context: HTMLElement | Document, settings: DrupalSettings) => void;
  detach?: (context: HTMLElement | Document, settings: DrupalSettings, trigger: string) => void;
}

/** Drupal settings object (drupalSettings). */
export interface DrupalSettings {
  path: {
    baseUrl: string;
    currentPath: string;
    currentPathIsAdmin: boolean;
    isFront: boolean;
    currentLanguage: string;
  };
  [key: string]: unknown;
}

/** Drupal global object. */
export interface DrupalGlobal {
  behaviors: Record<string, DrupalBehavior>;
  t: (str: string, args?: Record<string, string>, options?: Record<string, unknown>) => string;
  throwError: (error: Error) => void;
  attachBehaviors: (context?: HTMLElement | Document, settings?: DrupalSettings) => void;
}

// Extend the global Window interface so TypeScript knows about Drupal globals.
declare global {
  interface Window {
    Drupal: DrupalGlobal;
    drupalSettings: DrupalSettings;
  }
  const Drupal: DrupalGlobal;
  const drupalSettings: DrupalSettings;
}
