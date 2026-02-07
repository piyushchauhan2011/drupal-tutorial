<?php

declare(strict_types=1);

namespace Drupal\event_registration\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for event registration settings.
 *
 * CONFIG FORM BASE:
 * ─────────────────
 * ConfigFormBase extends FormBase and adds:
 *   - getEditableConfigNames() → Which config objects this form edits
 *   - Automatic loading/saving of config values
 *   - parent::buildForm() adds a save button
 *   - parent::submitForm() saves the config
 *
 * The config object name follows the convention:
 *   MODULE_NAME.settings
 * e.g., event_registration.settings
 *
 * Config values are stored in the database and can be exported to YAML.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   *
   * Returns the config object names this form edits.
   * This tells ConfigFormBase which config to load and save.
   */
  protected function getEditableConfigNames(): array {
    return ['event_registration.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'event_registration_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('event_registration.settings');

    $form['registration_open'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Registration is open'),
      '#description' => $this->t('Uncheck to globally disable event registration.'),
      '#default_value' => $config->get('registration_open'),
    ];

    $form['notification_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Notification email'),
      '#description' => $this->t('Email address to receive registration notifications. Leave empty to disable.'),
      '#default_value' => $config->get('notification_email'),
    ];

    $form['confirmation_message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Confirmation message'),
      '#description' => $this->t('Message shown after successful registration. Use @name and @event as placeholders.'),
      '#default_value' => $config->get('confirmation_message'),
      '#rows' => 3,
    ];

    $form['max_registrations_per_email'] = [
      '#type' => 'number',
      '#title' => $this->t('Max registrations per email'),
      '#description' => $this->t('Maximum number of events a single email can register for. 0 = unlimited.'),
      '#default_value' => $config->get('max_registrations_per_email'),
      '#min' => 0,
    ];

    // parent::buildForm() adds the submit button.
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('event_registration.settings')
      ->set('registration_open', (bool) $form_state->getValue('registration_open'))
      ->set('notification_email', $form_state->getValue('notification_email'))
      ->set('confirmation_message', $form_state->getValue('confirmation_message'))
      ->set('max_registrations_per_email', (int) $form_state->getValue('max_registrations_per_email'))
      ->save();

    // parent::submitForm() shows the "saved" message.
    parent::submitForm($form, $form_state);
  }

}
