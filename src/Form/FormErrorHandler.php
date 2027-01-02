<?php

namespace Drupal\varbase_components\Form;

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
 * Each error then stands once, at the field or the group of fields it is for.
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
    if ($errors) {
      $this->addParents($form);
    }
    if (!$errors || empty($form['#disable_inline_form_errors_summary']) || !empty($form['#disable_inline_form_errors'])) {
      return parent::handleFormErrors($form, $form_state);
    }

    $this->setElementErrorsFromFormState($form, $form_state);
    $placed = [];
    $this->placeErrors($form, $errors, $placed);

    $messages = [];
    foreach (array_diff_key($errors, $placed) as $error) {
      $messages[(string) $error] = $error;
    }
    // An error without a text only marks its field.
    unset($messages['']);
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
   * Gives the elements that a module added late their list of parents.
   *
   * Without it, Drupal core stops with an error while it looks for the element
   * of an error.
   */
  protected function addParents(array &$elements): void {
    foreach (Element::children($elements) as $key) {
      $elements[$key] += ['#parents' => [...$elements['#parents'] ?? [], $key]];
      $this->addParents($elements[$key]);
    }
  }

  /**
   * Leaves each error at one form element.
   *
   * Drupal core gives the error of a group to all fields of the group, and each
   * of them would repeat it in place of its own error.
   *
   * @param array $elements
   *   The form, or a part of it.
   * @param array $errors
   *   The errors of the form, keyed by the name of their form element.
   * @param true[] $placed
   *   Gets the names of the errors that need no message.
   * @param string|null $parent
   *   The name of the error of a parent element.
   */
  protected function placeErrors(array &$elements, array $errors, array &$placed, ?string $parent = NULL): void {
    foreach (Element::children($elements) as $key) {
      $element = &$elements[$key];
      $name = implode('][', $element['#parents'] ?? []);
      $error = $parent;
      if (isset($errors[$name]) && !in_array($name, ['', $parent], TRUE)) {
        // The error of the parent is enough for a part of it, such as the time
        // of a date.
        if ($parent !== NULL && (!empty($element['#error_no_message']) || (string) $errors[$name] === (string) $errors[$parent])) {
          $placed[$name] = TRUE;
        }
        else {
          $error = $name;
          $element['#errors'] = $errors[$name];
          unset($element['#error_no_message']);
        }
      }
      if ($error !== NULL) {
        if (empty($placed[$error]) && empty($element['#error_no_message']) && $this->printsError($element)) {
          $placed[$error] = TRUE;
        }
        else {
          $element['#error_no_message'] = TRUE;
        }
      }
      $this->placeErrors($element, $errors, $placed, $error);
    }
  }

  /**
   * Checks if the template of a form element prints its error.
   */
  protected function printsError(array $element): bool {
    // The script that sorts a table hides the weight of its rows.
    if (!Element::isVisibleElement($element) || !empty($element['#is_weight'])) {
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
