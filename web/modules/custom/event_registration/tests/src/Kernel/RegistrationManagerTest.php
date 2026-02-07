<?php

declare(strict_types=1);

namespace Drupal\Tests\event_registration\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;

/**
 * Tests the RegistrationManager service.
 *
 * KERNEL TESTS:
 * ─────────────
 * Kernel tests boot a minimal Drupal environment. They:
 * - Have a real database (SQLite in-memory)
 * - Can install modules and create entities
 * - Test service integration, DB operations, entity behavior
 * - Are faster than functional tests (no HTTP requests)
 * - Extend KernelTestBase
 * - Live in tests/src/Kernel/
 *
 * Use kernel tests when you need:
 * - A real database
 * - The service container
 * - Entity API
 * - But NOT a full browser/HTTP stack
 *
 * @group event_registration
 */
class RegistrationManagerTest extends KernelTestBase {

  /**
   * Modules to enable.
   *
   * @var array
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
   * The registration manager service.
   *
   * @var \Drupal\event_registration\Service\RegistrationManager
   */
  protected $registrationManager;

  /**
   * A test event node.
   *
   * @var \Drupal\node\NodeInterface
   */
  protected $eventNode;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Install entity schemas needed for nodes and users.
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');

    // Install our module's database schema.
    $this->installSchema('event_registration', ['event_registration']);

    // Install default config for required modules.
    $this->installConfig(['system', 'filter', 'event_registration']);

    // Create the 'event' node type.
    NodeType::create([
      'type' => 'event',
      'name' => 'Event',
    ])->save();

    // Create a test event node.
    $this->eventNode = Node::create([
      'type' => 'event',
      'title' => 'Test Event',
      'status' => 1,
    ]);
    $this->eventNode->save();

    // Get the service.
    $this->registrationManager = $this->container->get('event_registration.manager');
  }

  /**
   * Tests registering for an event.
   */
  public function testRegister(): void {
    $id = $this->registrationManager->register(
      $this->eventNode,
      'Alice',
      'alice@example.com',
      '+1234567890',
      'No notes',
    );

    $this->assertGreaterThan(0, $id);
    $this->assertSame(1, $this->registrationManager->getRegistrationCount($this->eventNode));
  }

  /**
   * Tests duplicate registration detection.
   */
  public function testDuplicateRegistration(): void {
    $this->registrationManager->register($this->eventNode, 'Alice', 'alice@example.com');

    $this->assertTrue(
      $this->registrationManager->isAlreadyRegistered($this->eventNode, 'alice@example.com')
    );
    $this->assertFalse(
      $this->registrationManager->isAlreadyRegistered($this->eventNode, 'bob@example.com')
    );
  }

  /**
   * Tests retrieving registrations.
   */
  public function testGetRegistrations(): void {
    $this->registrationManager->register($this->eventNode, 'Alice', 'alice@example.com');
    $this->registrationManager->register($this->eventNode, 'Bob', 'bob@example.com');

    $registrations = $this->registrationManager->getRegistrations($this->eventNode);

    $this->assertCount(2, $registrations);
    // Ordered by created DESC, but both have same timestamp in test.
    $emails = array_column($registrations, 'email');
    $this->assertContains('alice@example.com', $emails);
    $this->assertContains('bob@example.com', $emails);
  }

  /**
   * Tests registration count.
   */
  public function testGetRegistrationCount(): void {
    $this->assertSame(0, $this->registrationManager->getRegistrationCount($this->eventNode));

    $this->registrationManager->register($this->eventNode, 'Alice', 'alice@example.com');
    $this->assertSame(1, $this->registrationManager->getRegistrationCount($this->eventNode));

    $this->registrationManager->register($this->eventNode, 'Bob', 'bob@example.com');
    $this->assertSame(2, $this->registrationManager->getRegistrationCount($this->eventNode));
  }

}
