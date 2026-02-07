<?php

declare(strict_types=1);

namespace Drupal\Tests\event_registration\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * Tests the event_registration configuration system.
 *
 * TESTING CONFIGURATION:
 * ──────────────────────
 * This test verifies that:
 * - Default config is installed correctly from config/install/
 * - Config schema is valid (types match what we declared)
 * - Config can be read and updated programmatically
 * - The settings form route name is wired correctly
 *
 * WHY TEST CONFIG?
 * Config is the backbone of a module's behavior. If your default
 * config is missing a key, or your schema is wrong, things break
 * silently (wrong types, missing values, failed exports).
 *
 * @group event_registration
 */
class SettingsConfigTest extends KernelTestBase {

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
    $this->installConfig(['event_registration']);
  }

  /**
   * Tests that default configuration is installed.
   *
   * WHAT THIS TESTS:
   * When the module is installed, config/install/event_registration.settings.yml
   * should be imported into the active config. This test verifies all keys exist
   * with their expected default values.
   */
  public function testDefaultConfigInstalled(): void {
    $config = $this->config('event_registration.settings');

    // Verify all keys exist and have correct defaults.
    $this->assertTrue($config->get('registration_open'), 'Registration should be open by default.');
    $this->assertSame('', $config->get('notification_email'), 'Notification email should be empty by default.');
    $this->assertSame(
      'Thank you, @name! You have been registered for @event.',
      $config->get('confirmation_message')
    );
    $this->assertSame(0, $config->get('max_registrations_per_email'));
  }

  /**
   * Tests that configuration can be updated programmatically.
   *
   * WHAT THIS TESTS:
   * The config API (->set()->save()) should persist changes and they
   * should be readable with ->get(). This is how the SettingsForm
   * saves values.
   */
  public function testConfigCanBeUpdated(): void {
    $config = $this->config('event_registration.settings');

    // Update values.
    $config
      ->set('registration_open', FALSE)
      ->set('notification_email', 'admin@example.com')
      ->set('max_registrations_per_email', 5)
      ->save();

    // Re-read from storage to verify persistence.
    $fresh = $this->config('event_registration.settings');
    $this->assertFalse($fresh->get('registration_open'));
    $this->assertSame('admin@example.com', $fresh->get('notification_email'));
    $this->assertSame(5, $fresh->get('max_registrations_per_email'));
  }

  /**
   * Tests that config values have the correct types.
   *
   * WHAT THIS TESTS:
   * Config schema (config/schema/*.schema.yml) defines types for each key.
   * If the types are wrong, config export/import can break. This test
   * verifies the actual stored values match expected PHP types.
   */
  public function testConfigTypes(): void {
    $config = $this->config('event_registration.settings');

    $this->assertIsBool($config->get('registration_open'));
    $this->assertIsString($config->get('notification_email'));
    $this->assertIsString($config->get('confirmation_message'));
    $this->assertIsInt($config->get('max_registrations_per_email'));
  }

  /**
   * Tests that the module info.yml has a configure route.
   *
   * WHAT THIS TESTS:
   * The 'configure' key in info.yml adds a "Configure" link on the
   * Extend page. This test verifies it's set correctly.
   */
  public function testModuleHasConfigureRoute(): void {
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('event_registration');
    $this->assertSame('event_registration.settings', $info['configure']);
  }

}
