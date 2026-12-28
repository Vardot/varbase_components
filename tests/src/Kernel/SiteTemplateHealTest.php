<?php

declare(strict_types=1);

namespace Drupal\Tests\varbase_components\Kernel;

use Drupal\canvas\ComponentSource\ComponentSourceManager;
use Drupal\canvas\Entity\Component;
use Drupal\canvas\Entity\ContentTemplate;
use Drupal\Core\Recipe\Recipe;
use Drupal\Core\Recipe\RecipeAppliedEvent;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Tests that the layouts of a site template get real component versions.
 */
#[Group('varbase_components')]
#[RunTestsInSeparateProcesses]
class SiteTemplateHealTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'file',
    'image',
    'media',
    'node',
    'canvas',
    'varbase_components',
  ];

  /**
   * Tests a layout with a block whose version is "active".
   */
  public function testHealAfterSiteTemplate(): void {
    $this->installConfig(['system', 'node']);
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->container->get(ComponentSourceManager::class)->generateComponents();
    NodeType::create(['type' => 'event', 'name' => 'Event'])->save();
    ContentTemplate::create([
      'id' => 'node.event.full',
      'content_entity_type_id' => 'node',
      'content_entity_type_bundle' => 'event',
      'content_entity_type_view_mode' => 'full',
      'component_tree' => [
        [
          'uuid' => 'a1b2c3d4-0001-4a01-9a01-000000000001',
          'component_id' => 'block.system_branding_block',
          'component_version' => 'active',
          'inputs' => [
            'label' => 'Site branding',
            'label_display' => 'visible',
            'use_site_logo' => TRUE,
            'use_site_name' => TRUE,
            'use_site_slogan' => FALSE,
          ],
        ],
      ],
    ])->save();
    $layout = $this->config('canvas.content_template.node.event.full');
    $layout->set('dependencies', [])->save();
    $this->assertSame('active', $this->storedVersion());

    // Any other recipe leaves the layouts alone.
    $this->applyRecipe('Content type');
    $this->assertSame('active', $this->storedVersion());

    $this->applyRecipe('Site');
    $component = Component::load('block.system_branding_block');
    $this->assertInstanceOf(Component::class, $component);
    $this->assertSame($component->getActiveVersion(), $this->storedVersion());
    $dependencies = $this->config('canvas.content_template.node.event.full')->get('dependencies.config');
    $this->assertContains('canvas.component.block.system_branding_block', $dependencies);
  }

  /**
   * Tests that the settings of icon and date properties fit the schema.
   */
  public function testConfigSchema(): void {
    $this->enableModules(['datetime', 'options']);
    $typed_config = $this->container->get('config.typed');
    $this->assertArrayHasKey('allowed_icon_pack', $typed_config->getDefinition('field.field_settings.list_string')['mapping']);
    $this->assertArrayHasKey('value', $typed_config->getDefinition('field.value.datetime')['mapping']);
  }

  /**
   * Returns the version of the block stored in the layout.
   */
  private function storedVersion(): string {
    $tree = $this->config('canvas.content_template.node.event.full')->get('component_tree');
    return reset($tree)['component_version'];
  }

  /**
   * Dispatches the event of an applied recipe.
   */
  private function applyRecipe(string $type): void {
    $dir = $this->siteDirectory . '/' . $this->randomMachineName();
    mkdir($dir, 0777, TRUE);
    file_put_contents("$dir/recipe.yml", "name: Test\ntype: $type\n");
    $this->container->get(EventDispatcherInterface::class)
      ->dispatch(new RecipeAppliedEvent(Recipe::createFromDirectory($dir)));
  }

}
