<?php

declare(strict_types=1);

namespace Drupal\event_registration\Event;

/**
 * Defines event names for the event_registration module.
 *
 * This class contains constants for event names. Using a dedicated class
 * for event names is a Drupal convention that provides:
 *   - A single place to find all events a module dispatches
 *   - IDE autocomplete when subscribing to events
 *   - Type safety (no typos in event name strings)
 */
final class RegistrationEvents {

  /**
   * Dispatched after a successful registration.
   *
   * @Event
   *
   * @var string
   */
  const REGISTRATION_CREATED = 'event_registration.registration_created';

  /**
   * Dispatched when a registration is cancelled.
   *
   * @Event
   *
   * @var string
   */
  const REGISTRATION_CANCELLED = 'event_registration.registration_cancelled';

}
