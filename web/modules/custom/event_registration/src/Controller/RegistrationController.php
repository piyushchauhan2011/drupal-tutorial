<?php

declare(strict_types=1);

namespace Drupal\event_registration\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\event_registration\Service\RegistrationManager;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Controller for event registration pages.
 *
 * CONTROLLER BASICS:
 * ──────────────────
 * - Controllers handle HTTP requests and return responses.
 * - They extend ControllerBase which provides helper methods:
 *   - $this->t()           → Translation
 *   - $this->currentUser() → Current user
 *   - $this->config()      → Config factory
 *   - $this->entityTypeManager() → Entity operations
 * - Routes in *.routing.yml map URLs to controller methods.
 * - Dependencies are injected via create() + __construct() pattern.
 */
class RegistrationController extends ControllerBase {

  /**
   * Constructs a RegistrationController.
   *
   * DEPENDENCY INJECTION:
   * Dependencies are declared in the constructor and provided
   * by the service container via the create() factory method.
   * This makes the code testable and decoupled.
   */
  public function __construct(
    protected readonly RegistrationManager $registrationManager,
    protected readonly DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   *
   * This static factory method is how Drupal's service container
   * creates controllers. It pulls services by their ID and passes
   * them to __construct().
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('event_registration.manager'),
      $container->get('date.formatter'),
    );
  }

  /**
   * Displays a list of registrations for a specific event.
   *
   * RENDER ARRAYS:
   * Controllers return render arrays, not HTML strings.
   * A render array is a structured PHP array that Drupal's
   * render pipeline converts to HTML. This enables caching,
   * access control, and alter hooks.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The event node (auto-loaded from URL by parameter upcasting).
   *
   * @return array
   *   A render array.
   */
  public function listRegistrations(NodeInterface $node): array {
    // Ensure this is an event node.
    if ($node->bundle() !== 'event') {
      throw new NotFoundHttpException();
    }

    $registrations = $this->registrationManager->getRegistrations($node);

    if (empty($registrations)) {
      return [
        '#markup' => $this->t('No registrations yet for %event.', [
          '%event' => $node->label(),
        ]),
      ];
    }

    // Build a table render array.
    $header = [
      $this->t('Name'),
      $this->t('Email'),
      $this->t('Registered'),
    ];

    $rows = [];
    foreach ($registrations as $registration) {
      $rows[] = [
        $registration['name'],
        $registration['email'],
        $this->dateFormatter->format($registration['created'], 'short'),
      ];
    }

    return [
      'summary' => [
        '#markup' => $this->t('<p><strong>Total registrations:</strong> @count</p>', [
          '@count' => count($registrations),
        ]),
      ],
      'table' => [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $rows,
        '#empty' => $this->t('No registrations found.'),
        // Cache tags: invalidate when registrations change.
        '#cache' => [
          'tags' => ['event_registration:' . $node->id()],
        ],
      ],
      'back_link' => [
        '#type' => 'link',
        '#title' => $this->t('Back to @event', ['@event' => $node->label()]),
        '#url' => $node->toUrl(),
        '#attributes' => ['class' => ['button']],
      ],
    ];
  }

  /**
   * Displays a dashboard of registration statistics.
   *
   * @return array
   *   A render array.
   */
  public function dashboard(): array {
    $stats = $this->registrationManager->getStats();

    $header = [
      $this->t('Event'),
      $this->t('Registrations'),
      $this->t('Max Attendees'),
      $this->t('Availability'),
    ];

    $rows = [];
    foreach ($stats as $stat) {
      $rows[] = [
        [
          'data' => [
            '#type' => 'link',
            '#title' => $stat['title'],
            '#url' => $stat['url'],
          ],
        ],
        $stat['count'],
        $stat['max'] ?: $this->t('Unlimited'),
        $stat['max'] ? ($stat['max'] - $stat['count']) . ' ' . $this->t('spots left') : $this->t('Open'),
      ];
    }

    return [
      'table' => [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $rows,
        '#empty' => $this->t('No events found.'),
        '#cache' => [
          'tags' => ['event_registration_list'],
        ],
      ],
    ];
  }

}
