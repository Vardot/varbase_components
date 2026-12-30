<?php

namespace Drupal\varbase_components\Form;

use Drupal\Core\Form\FormElementHelper;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element;
use Drupal\inline_form_errors\FormErrorHandler as InlineFormErrorHandler;

/**
 * Shows the errors of a form at its fields, without the summary of all errors.
 *
 * Inline Form Errors adds a message with links to all wrong fields. A theme or
 * a module can leave this message out for a form:
 * @code
 * $form['#disable_inline_form_errors_summary'] = TRUE;
 * @endcode
 * An error that no field shows is still a message. A webform has it at its
 * start, any other form has it where the page shows its messages.
 *
 * @see https://www.drupal.org/project/drupal/issues/2880011
 */
class FormErrorHandler extends InlineFormErrorHandler {

  /**
   * The theme hooks whose templates print the error of their form element.
   */
  protected const ERROR_WRAPPERS = [
    'form_element',
    'fieldset',
    'details',
    'datetime_wrapper',
  ];

  /**
   * {@inheritdoc}
   */
  public function handleFormErrors(array &$form, FormStateInterface $form_state) {
    $errors = $form_state->getErrors();
    if (!$errors || empty($form['#disable_inline_form_errors_summary']) || !empty($form['#disable_inline_form_errors'])) {
      return parent::handleFormErrors($form, $form_state);
    }

    $messages = [];
    foreach ($errors as $name => $error) {
      if (!$this->showsError(FormElementHelper::getElementByName($name, $form))) {
        $messages[(string) $error] = $error;
      }
    }
    $this->setElementErrorsFromFormState($form, $form_state);

    if ($messages && isset($form['#webform_id']) && !$form_state->isProgrammed()) {
      $form = [
        'error_messages' => [
          '#theme' => 'status_messages',
          '#message_list' => ['error' => array_values($messages)],
          '#status_headings' => ['error' => $this->t('Error message')],
          '#weight' => -1000,
        ],
      ] + $form;
    }
    else {
      foreach ($messages as $message) {
        $this->messenger->addError($message);
      }
    }

    return $this;
  }

  /**
   * Checks if the error of a form element stands in the form.
   *
   * @param array $element
   *   The form element with the error, empty for an error without an element.
   *
   * @return bool
   *   TRUE if the element, or its parent, prints the error.
   */
  protected function showsError(array $element): bool {
    // The parent element prints the error, for example of a radio button.
    if (!empty($element['#error_no_message'])) {
      return TRUE;
    }
    if (!Element::isVisibleElement($element)) {
      return FALSE;
    }
    $hooks = [];
    foreach ($element['#theme_wrappers'] ?? [] as $key => $value) {
      $hooks[] = is_string($key) ? $key : $value;
    }
    // A group of fields, such as radios, gets its wrapper before rendering, and
    // only with a title or a description.
    if (isset($element['#title']) || isset($element['#description'])) {
      foreach ($element['#pre_render'] ?? [] as $callable) {
        $method = is_array($callable) ? end($callable) : $callable;
        if (is_string($method) && str_ends_with($method, 'CompositeFormElement')) {
          $hooks[] = $element['#wrapper_type'] ?? 'fieldset';
        }
      }
    }
    foreach ($hooks as $hook) {
      if (in_array(explode('__', $hook)[0], self::ERROR_WRAPPERS, TRUE)) {
        return TRUE;
      }
    }
    return FALSE;
  }

}
