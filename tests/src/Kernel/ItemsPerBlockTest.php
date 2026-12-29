<?php

declare(strict_types=1);

namespace Drupal\Tests\varbase_components\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

/**
 * Tests the setting "Items per block" of a Views block in Drupal Canvas.
 */
#[Group('varbase_components')]
#[RunTestsInSeparateProcesses]
class ItemsPerBlockTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['varbase_components'];

  /**
   * Tests the default value in the two forms of Canvas.
   */
  public function testDefaultValue(): void {
    // A number field is empty when the block uses the number of its view.
    $this->assertDefaultValue('', ['#type' => 'number', '#default_value' => 'none']);
    $this->assertDefaultValue(3, ['#type' => 'number', '#default_value' => 3]);
    // The list of core has an option "none".
    $this->assertDefaultValue('none', ['#type' => 'select', '#default_value' => 'none']);
  }

  /**
   * Tests that the update removes only the errors of this setting.
   */
  public function testUpdate(): void {
    $store = $this->container->get('keyvalue')->get('canvas.component_instance_form_violations');
    $store->set('items', $this->violations('override.items_per_page'));
    $store->set('other', $this->violations('override.items_per_page', 'views_label'));

    $this->container->get('module_handler')->loadInclude('varbase_components', 'install');
    varbase_components_update_10002();

    $this->assertSame(['other'], array_keys($store->getAll()));
  }

  /**
   * Asserts the default value of the setting after the form is altered.
   *
   * @param string|int $expected
   *   The expected default value.
   * @param array $element
   *   The form element of the setting.
   */
  protected function assertDefaultValue(string|int $expected, array $element): void {
    $settings = ['settings' => ['override' => ['items_per_page' => $element]]];
    $form = $settings + ['canvas_component_props' => ['uuid' => $settings]];
    $form_state = new FormState();
    $form_id = 'component_instance_form';
    $this->container->get('module_handler')->alter('form', $form, $form_state, $form_id);
    $this->assertSame($expected, $form['settings']['override']['items_per_page']['#default_value']);
    $this->assertSame($expected, $form['canvas_component_props']['uuid']['settings']['override']['items_per_page']['#default_value']);
  }

  /**
   * Builds a list of form errors.
   *
   * @param string ...$paths
   *   The settings with an error.
   */
  protected function violations(string ...$paths): ConstraintViolationList {
    return new ConstraintViolationList(array_map(
      static fn (string $path) => new ConstraintViolation('Error', NULL, [], NULL, $path, NULL),
      $paths,
    ));
  }

}
