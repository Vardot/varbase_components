<?php

declare(strict_types=1);

namespace Drupal\Tests\varbase_components\Kernel;

use Drupal\Core\Form\FormInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the error messages of a form that shows its errors at the fields.
 */
#[Group('varbase_components')]
#[RunTestsInSeparateProcesses]
class FormErrorHandlerTest extends KernelTestBase implements FormInterface {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'inline_form_errors', 'varbase_components'];

  /**
   * The top level properties of the form.
   *
   * @var array
   */
  protected array $properties = [];

  /**
   * The elements of the form.
   *
   * @var array
   */
  protected array $fields = [
    // These show their error.
    'text' => ['#type' => 'textfield', '#title' => 'Text'],
    'radios' => ['#type' => 'radios', '#title' => 'Radios', '#options' => ['a' => 'A']],
    'group' => ['#type' => 'fieldset', '#title' => 'Group'],
    // These do not.
    'radios_without_title' => ['#type' => 'radios', '#options' => ['a' => 'A']],
    'item' => ['#type' => 'container'],
    'hidden' => ['#type' => 'hidden'],
  ];

  /**
   * The names of the form elements with an error.
   *
   * @var string[]
   */
  protected array $names = ['text', 'radios', 'group', 'radios_without_title', 'item', 'hidden', 'the form'];

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'varbase_components_form_error_handler_test';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    return $this->properties + $this->fields + [
      'submit' => ['#type' => 'submit', '#value' => 'Send'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    foreach ($this->names as $name) {
      $form_state->setErrorByName($name === 'the form' ? '' : $name, "Error of $name");
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {}

  /**
   * Tests that only errors which no field shows are messages.
   */
  public function testWithoutSummary(): void {
    $this->properties = ['#disable_inline_form_errors_summary' => TRUE];
    $this->assertSame([
      'Error of radios_without_title',
      'Error of item',
      'Error of hidden',
      'Error of the form',
    ], $this->submit());
  }

  /**
   * Tests that a webform shows the errors itself which no field shows.
   */
  public function testWebform(): void {
    $this->properties = [
      '#disable_inline_form_errors_summary' => TRUE,
      '#webform_id' => 'contact',
    ];
    $form = $this->send();
    $this->assertSame('error_messages', array_key_first($form));
    $this->assertSame([
      'Error of radios_without_title',
      'Error of item',
      'Error of hidden',
      'Error of the form',
    ], $form['error_messages']['#message_list']['error']);
    $this->assertSame('Error of text', $form['text']['#errors']);
    $this->assertSame([], $this->container->get('messenger')->all());
  }

  /**
   * Tests that each error stands once, at the field or the group it is for.
   */
  public function testGroups(): void {
    $text = ['#type' => 'textfield', '#title' => 'Text'];
    $three = ['#tree' => TRUE, 'first' => $text, 'second' => $text, 'third' => $text];
    $this->properties = ['#disable_inline_form_errors_summary' => TRUE];
    $this->fields = [
      // The group shows its error, a field shows the one of its own.
      'group' => ['#type' => 'fieldset', '#title' => 'Group'] + $three,
      // The first field shows the error of a group that cannot.
      'container' => ['#type' => 'container', 'weight' => ['#type' => 'weight', '#title' => 'Weight']] + $three,
      // These leave their error to the group.
      'date' => ['#type' => 'fieldset', '#title' => 'Date', '#tree' => TRUE, 'time' => ['#error_no_message' => TRUE] + $text],
      'height' => ['#type' => 'fieldset', '#title' => 'Height', '#tree' => TRUE, 'inches' => ['#error_no_message' => TRUE] + $text],
      '2024' => $text,
    ];
    $this->names = ['group', 'group][second', 'container', 'date', 'date][time', 'height][inches', '2024'];
    $form = $this->send();
    $html = (string) $this->container->get('renderer')->renderRoot($form);
    preg_match_all('~Error of [\w\]\[]+~', $html, $printed);
    $this->assertSame([
      'Error of group',
      'Error of group][second',
      'Error of container',
      'Error of date',
      'Error of height][inches',
      'Error of 2024',
    ], $printed[0]);
    $this->assertSame([], $this->container->get('messenger')->all());
    // All fields of a wrong group are marked.
    $this->assertSame(9, preg_match_all('~<input[^>]* type="text"[^>]* aria-invalid="true"~', $html));
  }

  /**
   * Tests that an error without a text is not a message.
   */
  public function testEmptyError(): void {
    $this->properties = [
      '#disable_inline_form_errors_summary' => TRUE,
      '#validate' => [static fn (array &$form, FormStateInterface $form_state) => $form_state->setErrorByName('hidden')],
    ];
    $this->names = [];
    $this->assertSame([], $this->submit());
  }

  /**
   * Tests that a form without the property keeps the messages of core.
   */
  public function testSummary(): void {
    $messages = $this->submit();
    $this->assertContains('Error of the form', $messages);
    $this->assertStringContainsString('errors have been found', end($messages));
  }

  /**
   * Tests that all errors are messages when no field shows its error.
   */
  public function testWithoutInlineErrors(): void {
    $this->properties = [
      '#disable_inline_form_errors' => TRUE,
      '#disable_inline_form_errors_summary' => TRUE,
    ];
    $this->assertCount(7, $this->submit());
  }

  /**
   * Tests a form with an element that a module adds after the form is built.
   */
  public function testLateElement(): void {
    $this->fields = [
      'group' => [
        '#type' => 'container',
        '#after_build' => [
          static fn (array $group): array => $group + ['preview' => ['#title' => 'Preview', '#id' => 'preview']],
        ],
      ],
      'text' => ['#type' => 'textfield', '#title' => 'Text'],
    ];
    $this->names = ['text', 'the form'];
    $messages = $this->submit();
    $this->assertSame('Error of the form', $messages[0]);
    $this->assertStringContainsString('>Text</a>', $messages[1]);
  }

  /**
   * Submits the form by code.
   *
   * @return string[]
   *   The error messages.
   */
  protected function submit(): array {
    $form_state = new FormState();
    $this->container->get('form_builder')->submitForm($this, $form_state);
    $this->assertCount(count($this->names) ?: 1, $form_state->getErrors());
    return array_map('strval', $this->container->get('messenger')->messagesByType(MessengerInterface::TYPE_ERROR));
  }

  /**
   * Sends the form as a visitor does.
   *
   * @return array
   *   The form with its errors.
   */
  protected function send(): array {
    $form_state = new FormState();
    $form_state->setUserInput(['form_id' => $this->getFormId(), 'op' => 'Send']);
    $form = $this->container->get('form_builder')->buildForm($this, $form_state);
    $this->assertCount(count($this->names), $form_state->getErrors());
    return $form;
  }

}
