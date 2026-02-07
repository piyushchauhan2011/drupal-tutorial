<?php

declare(strict_types=1);

namespace Drupal\Tests\event_registration\Unit;

use Drupal\event_registration\Event\RegistrationEvent;
use Drupal\node\NodeInterface;
use Drupal\Tests\UnitTestCase;

/**
 * Tests the RegistrationEvent class.
 *
 * UNIT TESTS:
 * ───────────
 * Unit tests test a single class in isolation. They:
 * - Don't boot Drupal (fast!)
 * - Mock all dependencies
 * - Test pure logic, not integration
 * - Extend UnitTestCase
 * - Live in tests/src/Unit/
 *
 * Naming: The class name must end with "Test".
 * File: Must match the class name exactly.
 *
 * @group event_registration
 * @coversDefaultClass \Drupal\event_registration\Event\RegistrationEvent
 */
class RegistrationEventTest extends UnitTestCase {

  /**
   * Tests that getters return the correct values.
   *
   * @covers ::getEventNode
   * @covers ::getRegistrantName
   * @covers ::getRegistrantEmail
   * @covers ::getRegistrationId
   */
  public function testGetters(): void {
    // Create a mock NodeInterface — we don't need a real node for unit tests.
    $node = $this->createMock(NodeInterface::class);
    $node->method('label')->willReturn('Test Event');
    $node->method('id')->willReturn('42');

    $event = new RegistrationEvent($node, 'Alice Smith', 'alice@example.com', 7);

    $this->assertSame($node, $event->getEventNode());
    $this->assertSame('Alice Smith', $event->getRegistrantName());
    $this->assertSame('alice@example.com', $event->getRegistrantEmail());
    $this->assertSame(7, $event->getRegistrationId());
  }

  /**
   * Tests that the event carries the correct node.
   *
   * @covers ::getEventNode
   */
  public function testEventNodeLabel(): void {
    $node = $this->createMock(NodeInterface::class);
    $node->method('label')->willReturn('DrupalCon 2026');

    $event = new RegistrationEvent($node, 'Bob', 'bob@example.com', 1);

    $this->assertSame('DrupalCon 2026', $event->getEventNode()->label());
  }

}
