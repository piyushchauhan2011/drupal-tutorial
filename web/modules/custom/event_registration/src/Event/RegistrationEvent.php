<?php

declare(strict_types=1);

namespace Drupal\event_registration\Event;

use Drupal\Component\EventDispatcher\Event;
use Drupal\node\NodeInterface;

/**
 * Event dispatched when a user registers for an event.
 *
 * CUSTOM EVENTS:
 * ──────────────
 * Drupal uses Symfony's EventDispatcher component. Custom events:
 *   1. Define an Event class (this file) extending Symfony's Event
 *   2. Define event name constants (RegistrationEvents class)
 *   3. Dispatch the event from your code
 *   4. Other modules subscribe to it via EventSubscribers
 *
 * This is the OOP alternative to hooks. Events are:
 *   - Type-safe (the event object has typed properties)
 *   - Discoverable (IDE autocomplete works)
 *   - Stoppable (subscribers can stop propagation)
 *   - Prioritizable (subscribers run in priority order)
 */
class RegistrationEvent extends Event {

  /**
   * Constructs a RegistrationEvent.
   *
   * @param \Drupal\node\NodeInterface $event
   *   The event node.
   * @param string $name
   *   Registrant's name.
   * @param string $email
   *   Registrant's email.
   * @param int $registrationId
   *   The registration record ID.
   */
  public function __construct(
    protected readonly NodeInterface $event,
    protected readonly string $name,
    protected readonly string $email,
    protected readonly int $registrationId,
  ) {}

  /**
   * Gets the event node.
   */
  public function getEventNode(): NodeInterface {
    return $this->event;
  }

  /**
   * Gets the registrant's name.
   */
  public function getRegistrantName(): string {
    return $this->name;
  }

  /**
   * Gets the registrant's email.
   */
  public function getRegistrantEmail(): string {
    return $this->email;
  }

  /**
   * Gets the registration ID.
   */
  public function getRegistrationId(): int {
    return $this->registrationId;
  }

}
