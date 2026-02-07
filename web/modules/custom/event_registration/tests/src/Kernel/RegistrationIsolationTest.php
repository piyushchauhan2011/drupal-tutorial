<?php

declare(strict_types=1);

namespace Drupal\Tests\event_registration\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;

/**
 * Tests that registrations are properly isolated per event.
 *
 * TESTING DATA ISOLATION:
 * ───────────────────────
 * These tests verify that registrations for one event don't leak
 * into another event's data. This is a common source of bugs when
 * working with custom database tables — especially with incorrect
 * WHERE clauses or missing condition checks.
 *
 * PATTERN: Create multiple events, register users for each,
 * then verify counts and lists are correctly scoped.
 *
 * @group event_registration
 */
class RegistrationIsolationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'field',
    'text',
    'filter',
    'event_registration',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('event_registration', ['event_registration']);
    $this->installConfig(['system', 'filter', 'event_registration']);
    NodeType::create(['type' => 'event', 'name' => 'Event'])->save();
  }

  /**
   * Tests that registration counts are scoped per event.
   *
   * WHAT THIS CATCHES:
   * If getRegistrationCount() forgets the event_id condition,
   * it would return the total count across ALL events. This test
   * creates two events and verifies counts are independent.
   */
  public function testCountsArePerEvent(): void {
    $event1 = Node::create(['type' => 'event', 'title' => 'Event One', 'status' => 1]);
    $event1->save();
    $event2 = Node::create(['type' => 'event', 'title' => 'Event Two', 'status' => 1]);
    $event2->save();

    $manager = $this->container->get('event_registration.manager');

    // Register 3 people for event 1, 1 person for event 2.
    $manager->register($event1, 'Alice', 'alice@example.com');
    $manager->register($event1, 'Bob', 'bob@example.com');
    $manager->register($event1, 'Carol', 'carol@example.com');
    $manager->register($event2, 'Dave', 'dave@example.com');

    $this->assertSame(3, $manager->getRegistrationCount($event1));
    $this->assertSame(1, $manager->getRegistrationCount($event2));
  }

  /**
   * Tests that registration lists are scoped per event.
   *
   * Similar to testCountsArePerEvent, but checks the actual data
   * returned by getRegistrations() — not just the count.
   */
  public function testRegistrationListsArePerEvent(): void {
    $event1 = Node::create(['type' => 'event', 'title' => 'Event One', 'status' => 1]);
    $event1->save();
    $event2 = Node::create(['type' => 'event', 'title' => 'Event Two', 'status' => 1]);
    $event2->save();

    $manager = $this->container->get('event_registration.manager');
    $manager->register($event1, 'Alice', 'alice@example.com');
    $manager->register($event2, 'Bob', 'bob@example.com');

    $list1 = $manager->getRegistrations($event1);
    $list2 = $manager->getRegistrations($event2);

    $this->assertCount(1, $list1);
    $this->assertCount(1, $list2);
    $this->assertSame('alice@example.com', $list1[0]['email']);
    $this->assertSame('bob@example.com', $list2[0]['email']);
  }

  /**
   * Tests that duplicate check is scoped per event.
   *
   * WHAT THIS CATCHES:
   * The same email should be able to register for DIFFERENT events.
   * If isAlreadyRegistered() forgets the event_id condition, it would
   * block Alice from registering for Event 2 because she already
   * registered for Event 1.
   */
  public function testDuplicateCheckIsPerEvent(): void {
    $event1 = Node::create(['type' => 'event', 'title' => 'Event One', 'status' => 1]);
    $event1->save();
    $event2 = Node::create(['type' => 'event', 'title' => 'Event Two', 'status' => 1]);
    $event2->save();

    $manager = $this->container->get('event_registration.manager');
    $manager->register($event1, 'Alice', 'alice@example.com');

    // Same email registered for event1 but NOT event2.
    $this->assertTrue($manager->isAlreadyRegistered($event1, 'alice@example.com'));
    $this->assertFalse($manager->isAlreadyRegistered($event2, 'alice@example.com'));
  }

  /**
   * Tests registering for an event with zero registrations.
   *
   * EDGE CASE: Ensures empty state is handled correctly.
   * getRegistrations() should return an empty array (not NULL or error).
   * getRegistrationCount() should return 0 (not NULL).
   */
  public function testEmptyRegistrations(): void {
    $event = Node::create(['type' => 'event', 'title' => 'Empty Event', 'status' => 1]);
    $event->save();

    $manager = $this->container->get('event_registration.manager');

    $this->assertSame(0, $manager->getRegistrationCount($event));
    $this->assertSame([], $manager->getRegistrations($event));
    $this->assertFalse($manager->isAlreadyRegistered($event, 'nobody@example.com'));
  }

}
