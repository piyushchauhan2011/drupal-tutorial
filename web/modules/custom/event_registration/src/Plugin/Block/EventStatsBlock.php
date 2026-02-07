<?php

declare(strict_types=1);

namespace Drupal\event_registration\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\event_registration\Service\RegistrationManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides an 'Event Registration Stats' block.
 *
 * PLUGIN SYSTEM:
 * ──────────────
 * Plugins are Drupal's primary OOP extension mechanism. They are
 * swappable, discoverable components. Examples:
 *   - Block plugins (this file)
 *   - Field formatters / widgets
 *   - Image effects
 *   - Migration plugins
 *   - Condition plugins
 *
 * DISCOVERY:
 * Drupal 11 uses PHP 8 Attributes for plugin discovery (replacing
 * annotations from Drupal 8/9/10). The #[Block(...)] attribute below
 * tells Drupal's plugin manager about this block.
 *
 * KEY CONCEPTS:
 * - Plugin ID: Machine name, must be unique
 * - Admin label: Shown in the block placement UI
 * - Category: Groups blocks in the UI
 * - ContainerFactoryPluginInterface: Enables dependency injection
 */
#[Block(
  id: "event_registration_stats",
  admin_label: new TranslatableMarkup("Event Registration Stats"),
  category: new TranslatableMarkup("Custom"),
)]
class EventStatsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Constructs an EventStatsBlock.
   *
   * Block plugins receive extra constructor parameters (configuration,
   * plugin_id, plugin_definition) before your custom dependencies.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected readonly RegistrationManager $registrationManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('event_registration.manager'),
    );
  }

  /**
   * {@inheritdoc}
   *
   * build() returns the render array for the block's content.
   * This is where you define what the block displays.
   */
  public function build(): array {
    $stats = $this->registrationManager->getStats();
    $display_count = $this->configuration['display_count'] ?? 5;

    // Limit to configured count.
    $stats = array_slice($stats, 0, $display_count);

    if (empty($stats)) {
      return [
        '#markup' => $this->t('No events with registrations yet.'),
      ];
    }

    $items = [];
    foreach ($stats as $stat) {
      $items[] = [
        '#type' => 'inline_template',
        '#template' => '<strong><a href="{{ url }}">{{ title }}</a></strong> — {{ count }} {{ registrations }}',
        '#context' => [
          'url' => $stat['url']->toString(),
          'title' => $stat['title'],
          'count' => $stat['count'],
          'registrations' => $this->formatPlural($stat['count'], 'registration', 'registrations'),
        ],
      ];
    }

    return [
      'list' => [
        '#theme' => 'item_list',
        '#items' => $items,
        '#title' => $this->configuration['block_title'] ?? $this->t('Registration Stats'),
        '#cache' => [
          'tags' => ['event_registration_list'],
          'max-age' => 300,
        ],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   *
   * BLOCK CONFIGURATION:
   * Blocks can have their own settings, configured per-placement.
   * defaultConfiguration() provides defaults, blockForm() builds the
   * settings form, and blockSubmit() saves the values.
   */
  public function defaultConfiguration(): array {
    return [
      'display_count' => 5,
      'block_title' => 'Registration Stats',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $form['display_count'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of events to display'),
      '#default_value' => $this->configuration['display_count'],
      '#min' => 1,
      '#max' => 20,
    ];

    $form['block_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Block title text'),
      '#default_value' => $this->configuration['block_title'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['display_count'] = (int) $form_state->getValue('display_count');
    $this->configuration['block_title'] = $form_state->getValue('block_title');
  }

}
