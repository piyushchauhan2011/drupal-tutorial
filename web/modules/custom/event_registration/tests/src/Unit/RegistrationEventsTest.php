<?php

declare(strict_types=1);

namespace Drupal\Tests\event_registration\Unit;

use Drupal\event_registration\Event\RegistrationEvents;
use Drupal\Tests\UnitTestCase;

/**
 * Tests the RegistrationEvents constants.
 *
 * TESTING CONSTANTS & VALUE OBJECTS:
 * ──────────────────────────────────
 * Even simple classes deserve tests. Testing constants ensures:
 * - Event names don't accidentally change (breaking subscribers)
 * - The contract between dispatchers and subscribers is enforced
 * - Refactoring doesn't silently break event wiring
 *
 * This is a "safety net" test — it catches accidental renames.
 *
 * @group event_registration
 * @coversDefaultClass \Drupal\event_registration\Event\RegistrationEvents
 */
class RegistrationEventsTest extends UnitTestCase {

  /**
   * Tests that event name constants have expected values.
   *
   * WHY TEST CONSTANTS?
   * If someone renames REGISTRATION_CREATED but forgets to update
   * the subscriber's getSubscribedEvents(), the subscriber silently
   * stops working. This test catches that.
   *
   * @covers ::REGISTRATION_CREATED
   */
  public function testRegistrationCreatedConstant(): void {
    $this->assertSame(
      'event_registration.registration_created',
      RegistrationEvents::REGISTRATION_CREATED
    );
  }

  /**
   * Tests the cancelled event constant.
   *
   * @covers ::REGISTRATION_CANCELLED
   */
  public function testRegistrationCancelledConstant(): void {
    $this->assertSame(
      'event_registration.registration_cancelled',
      RegistrationEvents::REGISTRATION_CANCELLED
    );
  }

  /**
   * Tests that event names follow the module naming convention.
   *
   * CONVENTION: event names should be prefixed with the module name
   * to avoid collisions with other modules' events.
   */
  public function testEventNamesFollowConvention(): void {
    $this->assertStringStartsWith(
      'event_registration.',
      RegistrationEvents::REGISTRATION_CREATED,
      'Event names should be prefixed with the module name.'
    );
    $this->assertStringStartsWith(
      'event_registration.',
      RegistrationEvents::REGISTRATION_CANCELLED,
      'Event names should be prefixed with the module name.'
    );
  }

}
