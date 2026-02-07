<?php

declare(strict_types=1);

namespace Drupal\event_registration\Service;

use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\event_registration\Event\RegistrationEvent;
use Drupal\event_registration\Event\RegistrationEvents;
use Drupal\node\NodeInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Service for managing event registrations.
 *
 * SERVICES & DEPENDENCY INJECTION:
 * ─────────────────────────────────
 * A service is a PHP object managed by Drupal's service container.
 *
 * Why use services?
 * - Reusable: Any controller, form, or module can use this service.
 * - Testable: Dependencies are injected, making mocking easy.
 * - Decoupled: Business logic lives here, not in controllers/forms.
 * - Discoverable: Registered in *.services.yml, available container-wide.
 *
 * This service handles all registration CRUD operations using the
 * database directly (for learning purposes). In production, you might
 * use a custom entity instead (covered in Phase 7).
 */
class RegistrationManager {

  /**
   * Constructs a RegistrationManager.
   *
   * PHP 8 constructor promotion: declaring properties directly in the
   * constructor parameters (readonly) is cleaner than separate property
   * declarations + manual assignment.
   */
  public function __construct(
    protected readonly Connection $database,
    protected readonly EntityTypeManagerInterface $entityTypeManager,
    protected readonly AccountProxyInterface $currentUser,
    protected readonly CacheTagsInvalidatorInterface $cacheTagsInvalidator,
    protected readonly EventDispatcherInterface $eventDispatcher,
  ) {}

  /**
   * Registers a user for an event.
   *
   * @param \Drupal\node\NodeInterface $event
   *   The event node.
   * @param string $name
   *   Registrant's name.
   * @param string $email
   *   Registrant's email.
   * @param string $phone
   *   Registrant's phone (optional).
   * @param string $notes
   *   Additional notes (optional).
   *
   * @return int
   *   The registration ID.
   */
  public function register(NodeInterface $event, string $name, string $email, string $phone = '', string $notes = ''): int {
    $id = (int) $this->database->insert('event_registration')
      ->fields([
        'event_id' => $event->id(),
        'uid' => $this->currentUser->id(),
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'notes' => $notes,
        'created' => \Drupal::time()->getRequestTime(),
      ])
      ->execute();

    // Invalidate cache tags so registration lists update.
    $this->cacheTagsInvalidator->invalidateTags([
      'event_registration:' . $event->id(),
      'event_registration_list',
    ]);

    // Dispatch a custom event so other modules can react.
    $registration_event = new RegistrationEvent($event, $name, $email, $id);
    $this->eventDispatcher->dispatch($registration_event, RegistrationEvents::REGISTRATION_CREATED);

    return $id;
  }

  /**
   * Gets all registrations for an event.
   *
   * @param \Drupal\node\NodeInterface $event
   *   The event node.
   *
   * @return array
   *   Array of registration records.
   */
  public function getRegistrations(NodeInterface $event): array {
    return $this->database->select('event_registration', 'er')
      ->fields('er')
      ->condition('event_id', $event->id())
      ->orderBy('created', 'DESC')
      ->execute()
      ->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Gets the registration count for an event.
   */
  public function getRegistrationCount(NodeInterface $event): int {
    return (int) $this->database->select('event_registration', 'er')
      ->condition('event_id', $event->id())
      ->countQuery()
      ->execute()
      ->fetchField();
  }

  /**
   * Checks if an email is already registered for an event.
   */
  public function isAlreadyRegistered(NodeInterface $event, string $email): bool {
    $count = (int) $this->database->select('event_registration', 'er')
      ->condition('event_id', $event->id())
      ->condition('email', $email)
      ->countQuery()
      ->execute()
      ->fetchField();

    return $count > 0;
  }

  /**
   * Gets registration statistics for all events.
   *
   * @return array
   *   Array of stats per event.
   */
  public function getStats(): array {
    $query = $this->database->select('event_registration', 'er');
    $query->addField('er', 'event_id');
    $query->addExpression('COUNT(*)', 'count');
    $query->groupBy('er.event_id');
    $results = $query->execute()->fetchAllAssoc('event_id', \PDO::FETCH_ASSOC);

    $storage = $this->entityTypeManager->getStorage('node');
    $stats = [];

    // Load all event nodes.
    $nids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'event')
      ->condition('status', 1)
      ->sort('title')
      ->execute();

    $nodes = $storage->loadMultiple($nids);

    foreach ($nodes as $node) {
      $stats[] = [
        'title' => $node->label(),
        'url' => $node->toUrl(),
        'count' => (int) ($results[$node->id()]['count'] ?? 0),
        'max' => (int) $node->get('field_max_attendees')->value,
      ];
    }

    return $stats;
  }

}
