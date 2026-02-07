<?php

declare(strict_types=1);

namespace Drupal\event_registration\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\event_registration\Service\RegistrationManager;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Form for registering to an event.
 *
 * FORM API BASICS:
 * ────────────────
 * Drupal's Form API is a structured way to build, validate, and process forms.
 *
 * Every form class must implement:
 *   1. getFormId()    → Unique machine name for the form
 *   2. buildForm()    → Returns a render array of form elements
 *   3. submitForm()   → Processes the form after validation
 *
 * Optionally:
 *   4. validateForm() → Custom validation logic
 *
 * Form elements are render arrays with '#type' keys:
 *   '#type' => 'textfield'  → Text input
 *   '#type' => 'email'      → Email input
 *   '#type' => 'textarea'   → Multi-line text
 *   '#type' => 'select'     → Dropdown
 *   '#type' => 'checkbox'   → Single checkbox
 *   '#type' => 'submit'     → Submit button
 *
 * FormBase vs ConfigFormBase:
 *   - FormBase: General-purpose forms (this class)
 *   - ConfigFormBase: Forms that save to Drupal's config system (see SettingsForm)
 */
class RegistrationForm extends FormBase {

  /**
   * The event node being registered for.
   */
  protected NodeInterface $event;

  /**
   * Constructs a RegistrationForm.
   */
  public function __construct(
    protected readonly RegistrationManager $registrationManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('event_registration.manager'),
    );
  }

  /**
   * {@inheritdoc}
   *
   * Every form needs a unique ID. This is used for:
   * - hook_form_alter() targeting
   * - CSRF token generation
   * - Caching
   */
  public function getFormId(): string {
    return 'event_registration_form';
  }

  /**
   * {@inheritdoc}
   *
   * Builds the form render array. The $node parameter comes from the route
   * definition — Drupal automatically upcasts the {node} URL parameter
   * to a full NodeInterface object.
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?NodeInterface $node = NULL): array {
    // Validate this is an event node.
    if (!$node || $node->bundle() !== 'event') {
      throw new NotFoundHttpException();
    }

    $this->event = $node;

    // Check if registration is still open.
    $config = $this->config('event_registration.settings');
    if (!$config->get('registration_open')) {
      $form['closed'] = [
        '#markup' => $this->t('<p>Registration is currently closed.</p>'),
      ];
      return $form;
    }

    // Check capacity.
    $max = (int) $node->get('field_max_attendees')->value;
    $current = $this->registrationManager->getRegistrationCount($node);
    if ($max > 0 && $current >= $max) {
      $form['full'] = [
        '#markup' => $this->t('<p>This event is full. Maximum capacity of @max has been reached.</p>', [
          '@max' => $max,
        ]),
      ];
      return $form;
    }

    // Display event info.
    $form['event_info'] = [
      '#markup' => $this->t('<h3>Register for: @title</h3>', [
        '@title' => $node->label(),
      ]),
    ];

    if ($max > 0) {
      $form['availability'] = [
        '#markup' => $this->t('<p>@remaining of @max spots remaining.</p>', [
          '@remaining' => $max - $current,
          '@max' => $max,
        ]),
      ];
    }

    // Form fields.
    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Your Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#default_value' => $this->currentUser()->isAuthenticated()
        ? $this->currentUser()->getDisplayName()
        : '',
    ];

    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#required' => TRUE,
      '#default_value' => $this->currentUser()->isAuthenticated()
        ? $this->currentUser()->getEmail()
        : '',
    ];

    $form['phone'] = [
      '#type' => 'tel',
      '#title' => $this->t('Phone Number'),
      '#required' => FALSE,
    ];

    $form['notes'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Additional Notes'),
      '#description' => $this->t('Dietary requirements, accessibility needs, etc.'),
      '#rows' => 3,
    ];

    // Store the node ID as a hidden value.
    $form['event_id'] = [
      '#type' => 'hidden',
      '#value' => $node->id(),
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Register'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   *
   * VALIDATION:
   * Runs after the form is submitted but before submitForm().
   * Use $form_state->setErrorByName() to flag field errors.
   * The form will re-render with error messages if any are set.
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $email = $form_state->getValue('email');

    // Check for duplicate registration.
    if ($this->registrationManager->isAlreadyRegistered($this->event, $email)) {
      $form_state->setErrorByName('email', $this->t(
        'The email @email is already registered for this event.',
        ['@email' => $email]
      ));
    }
  }

  /**
   * {@inheritdoc}
   *
   * SUBMISSION:
   * Runs after validation passes. Process the data and redirect.
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->registrationManager->register(
      $this->event,
      $form_state->getValue('name'),
      $form_state->getValue('email'),
      $form_state->getValue('phone') ?? '',
      $form_state->getValue('notes') ?? '',
    );

    // Show a success message.
    $this->messenger()->addStatus($this->t(
      'Thank you, @name! You have been registered for @event.',
      [
        '@name' => $form_state->getValue('name'),
        '@event' => $this->event->label(),
      ]
    ));

    // Redirect back to the event page.
    $form_state->setRedirectUrl($this->event->toUrl());
  }

}
