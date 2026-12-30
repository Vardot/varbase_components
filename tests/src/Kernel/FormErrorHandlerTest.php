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
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'varbase_components_form_error_handler_test';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    return $this->properties + [
      // These show their error.
      'text' => ['#type' => 'textfield', '#title' => 'Text'],
      'radios' => ['#type' => 'radios', '#title' => 'Radios', '#options' => ['a' => 'A']],
      'group' => ['#type' => 'fieldset', '#title' => 'Group'],
      // These do not.
      'radios_without_title' => ['#type' => 'radios', '#options' => ['a' => 'A']],
      'item' => ['#type' => 'container'],
      'hidden' => ['#type' => 'hidden'],
      'submit' => ['#type' => 'submit', '#value' => 'Send'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    foreach (['text', 'radios', 'group', 'radios_without_title', 'item', 'hidden'] as $name) {
      $form_state->setError($form[$name], "Error of $name");
    }
    $form_state->setErrorByName('', 'Error of the form');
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
    $form_state = new FormState();
    $form_state->setUserInput(['form_id' => $this->getFormId(), 'op' => 'Send']);
    $form = $this->container->get('form_builder')->buildForm($this, $form_state);
    $this->assertCount(7, $form_state->getErrors());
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
   * Submits the form.
   *
   * @return string[]
   *   The error messages.
   */
  protected function submit(): array {
    $form_state = new FormState();
    $this->container->get('form_builder')->submitForm($this, $form_state);
    $this->assertCount(7, $form_state->getErrors());
    return array_map('strval', $this->container->get('messenger')->messagesByType(MessengerInterface::TYPE_ERROR));
  }

}
