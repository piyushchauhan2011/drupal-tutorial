<?php

declare(strict_types=1);

namespace Drupal\event_registration\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Helper service demonstrating EntityQuery usage.
 *
 * ENTITY QUERY:
 * ─────────────
 * EntityQuery is Drupal's API for querying entities without writing SQL.
 * It abstracts the database, works with all entity types, and respects
 * access control.
 *
 * Key methods:
 *   ->condition('field_name', $value, $operator)  — WHERE clause
 *   ->sort('field_name', 'ASC'|'DESC')            — ORDER BY
 *   ->range($start, $length)                       — LIMIT/OFFSET
 *   ->count()                                      — COUNT query
 *   ->accessCheck(TRUE|FALSE)                      — Access control
 *   ->exists('field_name')                         — Field has a value
 *   ->notExists('field_name')                      — Field is empty
 *
 * Operators: =, <>, <, <=, >, >=, IN, NOT IN, BETWEEN,
 *            LIKE, NOT LIKE, STARTS_WITH, ENDS_WITH, CONTAINS
 *
 * IMPORTANT: Always call ->accessCheck() explicitly.
 * TRUE = respect permissions (for user-facing queries)
 * FALSE = bypass permissions (for admin/system queries)
 */
class EventQueryHelper {

  public function __construct(
    protected readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Gets upcoming events (date in the future).
   *
   * @param int $limit
   *   Maximum number of results.
   *
   * @return \Drupal\node\NodeInterface[]
   *   Array of event nodes.
   */
  public function getUpcomingEvents(int $limit = 10): array {
    $now = date('Y-m-d\TH:i:s');

    $nids = $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'event')
      ->condition('status', 1)
      ->condition('field_event_date.value', $now, '>=')
      ->sort('field_event_date.value', 'ASC')
      ->range(0, $limit)
      ->execute();

    return $this->entityTypeManager->getStorage('node')->loadMultiple($nids);
  }

  /**
   * Gets featured events.
   *
   * @return \Drupal\node\NodeInterface[]
   *   Array of featured event nodes.
   */
  public function getFeaturedEvents(): array {
    $nids = $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'event')
      ->condition('status', 1)
      ->condition('field_featured', 1)
      ->sort('field_event_date.value', 'ASC')
      ->execute();

    return $this->entityTypeManager->getStorage('node')->loadMultiple($nids);
  }

  /**
   * Gets events by category.
   *
   * @param int $term_id
   *   The taxonomy term ID for the event category.
   *
   * @return \Drupal\node\NodeInterface[]
   *   Array of event nodes.
   */
  public function getEventsByCategory(int $term_id): array {
    $nids = $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'event')
      ->condition('status', 1)
      ->condition('field_event_category', $term_id)
      ->sort('field_event_date.value', 'ASC')
      ->execute();

    return $this->entityTypeManager->getStorage('node')->loadMultiple($nids);
  }

  /**
   * Gets events with available spots (max_attendees not reached).
   *
   * Demonstrates a more complex query with OR conditions.
   *
   * @return \Drupal\node\NodeInterface[]
   *   Array of event nodes.
   */
  public function getAvailableEvents(): array {
    $storage = $this->entityTypeManager->getStorage('node');
    $query = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'event')
      ->condition('status', 1);

    // OR group: max_attendees is 0 (unlimited) OR max_attendees > current count
    // Note: EntityQuery can't directly compare two fields or do subqueries,
    // so for complex logic like "spots remaining", you'd load entities and
    // filter in PHP, or use a direct database query.
    //
    // Here we just get events with max_attendees > 0 OR no max set.
    $or = $query->orConditionGroup()
      ->condition('field_max_attendees', 0)
      ->notExists('field_max_attendees');

    $nids = $query
      ->condition($or)
      ->sort('field_event_date.value', 'ASC')
      ->execute();

    return $storage->loadMultiple($nids);
  }

  /**
   * Counts events by content type.
   *
   * @return int
   *   The total number of published events.
   */
  public function countPublishedEvents(): int {
    return (int) $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', 'event')
      ->condition('status', 1)
      ->count()
      ->execute();
  }

  /**
   * Search events by title keyword.
   *
   * @param string $keyword
   *   The keyword to search for.
   *
   * @return \Drupal\node\NodeInterface[]
   *   Array of matching event nodes.
   */
  public function searchEvents(string $keyword): array {
    $nids = $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'event')
      ->condition('status', 1)
      ->condition('title', $keyword, 'CONTAINS')
      ->sort('title', 'ASC')
      ->execute();

    return $this->entityTypeManager->getStorage('node')->loadMultiple($nids);
  }

}
