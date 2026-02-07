<?php

declare(strict_types=1);

namespace Drupal\event_registration\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\event_registration\Event\RegistrationEvent;
use Drupal\event_registration\Event\RegistrationEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Subscribes to registration events.
 *
 * EVENT SUBSCRIBERS:
 * ──────────────────
 * Event subscribers are the OOP alternative to hooks for reacting to
 * system events. They implement EventSubscriberInterface.
 *
 * HOOKS VS EVENTS:
 * ┌─────────────────┬──────────────────────────────────────────┐
 * │ Hooks            │ Events                                   │
 * ├─────────────────┼──────────────────────────────────────────┤
 * │ Procedural PHP   │ OOP classes                              │
 * │ *.module file    │ src/EventSubscriber/ directory           │
 * │ No priority      │ Priority-ordered execution               │
 * │ Can't stop chain │ Can stop propagation                     │
 * │ String-based     │ Typed event objects                      │
 * │ Drupal-specific  │ Symfony standard (portable knowledge)    │
 * └─────────────────┴──────────────────────────────────────────┘
 *
 * HOW IT WORKS:
 * 1. getSubscribedEvents() returns [event_name => method_name]
 * 2. The event dispatcher calls your method when that event fires
 * 3. Your method receives the typed Event object
 * 4. Register via services.yml with tag: { name: event_subscriber }
 */
class RegistrationSubscriber implements EventSubscriberInterface {

  /**
   * The logger channel.
   */
  protected LoggerChannelInterface $logger;

  /**
   * Constructs a RegistrationSubscriber.
   */
  public function __construct(
    LoggerChannelFactoryInterface $loggerFactory,
    protected readonly ConfigFactoryInterface $configFactory,
  ) {
    $this->logger = $loggerFactory->get('event_registration');
  }

  /**
   * {@inheritdoc}
   *
   * Returns an array of event names mapped to method names.
   * Optional: specify priority (higher = runs first).
   *
   * Format:
   *   'event.name' => 'methodName'
   *   'event.name' => ['methodName', priority]
   *   'event.name' => [['method1', 100], ['method2', 50]]
   */
  public static function getSubscribedEvents(): array {
    return [
      RegistrationEvents::REGISTRATION_CREATED => [
        ['onRegistrationCreated', 100],
        ['logRegistration', 50],
      ],
    ];
  }

  /**
   * Reacts to a new registration — could send notifications.
   *
   * Priority 100 (runs first).
   *
   * @param \Drupal\event_registration\Event\RegistrationEvent $event
   *   The registration event.
   */
  public function onRegistrationCreated(RegistrationEvent $event): void {
    $config = $this->configFactory->get('event_registration.settings');
    $notification_email = $config->get('notification_email');

    if (!empty($notification_email)) {
      // In a real module, you'd use Drupal's mail system here:
      // \Drupal::service('plugin.manager.mail')->mail(...)
      //
      // For learning purposes, we just log it.
      $this->logger->info('Would send notification to @email: @name registered for @event.', [
        '@email' => $notification_email,
        '@name' => $event->getRegistrantName(),
        '@event' => $event->getEventNode()->label(),
      ]);
    }
  }

  /**
   * Logs every registration.
   *
   * Priority 50 (runs after onRegistrationCreated).
   *
   * @param \Drupal\event_registration\Event\RegistrationEvent $event
   *   The registration event.
   */
  public function logRegistration(RegistrationEvent $event): void {
    $this->logger->notice('New registration #@id: @name (@email) for "@event".', [
      '@id' => $event->getRegistrationId(),
      '@name' => $event->getRegistrantName(),
      '@email' => $event->getRegistrantEmail(),
      '@event' => $event->getEventNode()->label(),
    ]);
  }

}
