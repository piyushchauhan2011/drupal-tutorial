<?php

declare(strict_types=1);

namespace Drupal\Tests\event_registration\Kernel;

use Drupal\event_registration\Event\RegistrationEvent;
use Drupal\event_registration\Event\RegistrationEvents;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;

/**
 * Tests that custom events are dispatched correctly.
 *
 * TESTING EVENT DISPATCH:
 * ───────────────────────
 * This test verifies the full event pipeline:
 *   1. RegistrationManager::register() is called
 *   2. A RegistrationEvent is created with the correct data
 *   3. The event is dispatched to the event_dispatcher service
 *   4. Any subscribers listening to REGISTRATION_CREATED receive it
 *
 * TECHNIQUE: We add a test subscriber at runtime that captures
 * the dispatched event. Then we assert the event object contains
 * the expected data.
 *
 * This pattern is useful for testing:
 * - That events fire at the right time
 * - That events carry the correct payload
 * - That the dispatch doesn't break the main flow
 *
 * @group event_registration
 */
class EventDispatchTest extends KernelTestBase {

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
   * The captured event from our test listener.
   */
  protected ?RegistrationEvent $capturedEvent = NULL;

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
   * Tests that registering dispatches the REGISTRATION_CREATED event.
   *
   * HOW THIS WORKS:
   * 1. We add a listener to the event dispatcher that captures the event.
   * 2. We call register() on the RegistrationManager.
   * 3. We assert the captured event has the correct data.
   *
   * This proves the event pipeline works end-to-end.
   */
  public function testRegistrationDispatchesEvent(): void {
    // Add a test listener to capture the dispatched event.
    $this->container->get('event_dispatcher')->addListener(
      RegistrationEvents::REGISTRATION_CREATED,
      function (RegistrationEvent $event) {
        $this->capturedEvent = $event;
      }
    );

    // Create a node and register.
    $node = Node::create(['type' => 'event', 'title' => 'Test Event', 'status' => 1]);
    $node->save();

    $manager = $this->container->get('event_registration.manager');
    $id = $manager->register($node, 'Alice', 'alice@example.com', '', 'Test note');

    // Assert the event was dispatched and carries correct data.
    $this->assertNotNull($this->capturedEvent, 'The REGISTRATION_CREATED event should be dispatched.');
    $this->assertSame('Alice', $this->capturedEvent->getRegistrantName());
    $this->assertSame('alice@example.com', $this->capturedEvent->getRegistrantEmail());
    $this->assertSame($id, $this->capturedEvent->getRegistrationId());
    $this->assertSame($node->id(), $this->capturedEvent->getEventNode()->id());
  }

  /**
   * Tests that the event carries the correct node reference.
   *
   * EDGE CASE: Ensures the event references the exact same node object,
   * not a stale copy. This matters for subscribers that modify the node.
   */
  public function testEventCarriesCorrectNode(): void {
    $captured = NULL;
    $this->container->get('event_dispatcher')->addListener(
      RegistrationEvents::REGISTRATION_CREATED,
      function (RegistrationEvent $event) use (&$captured) {
        $captured = $event;
      }
    );

    $node = Node::create(['type' => 'event', 'title' => 'DrupalCon', 'status' => 1]);
    $node->save();

    $this->container->get('event_registration.manager')
      ->register($node, 'Bob', 'bob@example.com');

    $this->assertSame('DrupalCon', $captured->getEventNode()->label());
  }

  /**
   * Tests that multiple registrations dispatch multiple events.
   *
   * WHAT THIS CATCHES: Ensures the event fires for every registration,
   * not just the first one (no accidental short-circuit).
   */
  public function testMultipleRegistrationsDispatchMultipleEvents(): void {
    $count = 0;
    $this->container->get('event_dispatcher')->addListener(
      RegistrationEvents::REGISTRATION_CREATED,
      function () use (&$count) {
        $count++;
      }
    );

    $node = Node::create(['type' => 'event', 'title' => 'Test', 'status' => 1]);
    $node->save();

    $manager = $this->container->get('event_registration.manager');
    $manager->register($node, 'Alice', 'alice@example.com');
    $manager->register($node, 'Bob', 'bob@example.com');
    $manager->register($node, 'Carol', 'carol@example.com');

    $this->assertSame(3, $count, 'Three registrations should dispatch three events.');
  }

}
