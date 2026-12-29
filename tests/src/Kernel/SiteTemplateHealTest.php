<?php

declare(strict_types=1);

namespace Drupal\Tests\varbase_components\Kernel;

use Drupal\canvas\ComponentSource\ComponentSourceManager;
use Drupal\canvas\Entity\Component;
use Drupal\canvas\Entity\ContentTemplate;
use Drupal\canvas\Entity\JavaScriptComponent;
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
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'node']);
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    NodeType::create(['type' => 'event', 'name' => 'Event'])->save();
  }

  /**
   * Tests a layout with a block whose version is "active".
   */
  public function testHealAfterSiteTemplate(): void {
    $this->container->get(ComponentSourceManager::class)->generateComponents();
    $this->createLayout('block.system_branding_block', 'active', [
      'label' => 'Site branding',
      'label_display' => 'visible',
      'use_site_logo' => TRUE,
      'use_site_name' => TRUE,
      'use_site_slogan' => FALSE,
    ]);
    $layout = $this->config('canvas.content_template.node.event.full');
    $layout->set('dependencies', [])->save();
    $this->assertSame('active', $this->storedVersion());

    // Any other recipe leaves the layouts alone.
    $this->applyRecipe('Content type');
    $this->assertSame('active', $this->storedVersion());

    $this->applyRecipe('Site');
    $this->assertSame($this->activeVersion('block.system_branding_block'), $this->storedVersion());
    $dependencies = $this->config('canvas.content_template.node.event.full')->get('dependencies.config');
    $this->assertContains('canvas.component.block.system_branding_block', $dependencies);
  }

  /**
   * Tests a layout with an older version of a component.
   */
  public function testCurrentVersionsAfterSiteTemplate(): void {
    $title = ['type' => 'string', 'title' => 'Title', 'examples' => ['A note']];
    $note = JavaScriptComponent::create([
      'machineName' => 'note',
      'name' => 'Note',
      'status' => TRUE,
      'props' => ['title' => $title],
      'slots' => [],
      'js' => ['original' => '', 'compiled' => ''],
      'css' => ['original' => '', 'compiled' => ''],
      'dataDependencies' => [],
    ]);
    $note->save();
    $old_version = $this->activeVersion('js.note');
    $this->createLayout('js.note', $old_version, ['title' => 'Bring a coat']);

    $subtitle = ['type' => 'string', 'title' => 'Subtitle', 'examples' => ['More']];
    $note->setProps(['title' => $title, 'subtitle' => $subtitle])->save();
    $this->assertNotSame($old_version, $this->activeVersion('js.note'));

    $this->applyRecipe('Content type');
    $this->assertSame($old_version, $this->storedVersion());

    $this->applyRecipe('Site');
    $this->assertSame($this->activeVersion('js.note'), $this->storedVersion());
    $layout = ContentTemplate::load('node.event.full');
    $this->assertInstanceOf(ContentTemplate::class, $layout);
    $this->assertSame(['title' => 'Bring a coat'], $layout->getComponentTree()->first()?->getInputs());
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
   * Tests that a component with the "noUi" mark is not offered any longer.
   */
  public function testHiddenComponent(): void {
    $this->enableModules(['options']);
    $this->installEntitySchema('canvas_page');
    $this->container->get(ComponentSourceManager::class)->generateComponents();
    // The image of Canvas has the mark. An older release offered it.
    Component::create([
      'id' => 'sdc.canvas.image',
      'label' => 'Image',
      'provider' => 'canvas',
      'source' => 'sdc',
      'source_local_id' => 'canvas:image',
      'active_version' => '0123456789abcdef',
      'versioned_properties' => [
        'active' => ['settings' => ['prop_field_definitions' => []]],
      ],
      'status' => TRUE,
    ])->save();
    $this->createLayout('sdc.canvas.image', '0123456789abcdef', []);
    $this->config('canvas.content_template.node.event.full')->set('dependencies', [])->save();

    $rebuild = fn () => $this->container->get('module_handler')->invoke('varbase_components', 'rebuild');
    $rebuild();
    $this->assertFalse($this->config('canvas.component.sdc.canvas.image')->get('status'));

    ContentTemplate::load('node.event.full')?->delete();
    $rebuild();
    $this->assertTrue($this->config('canvas.component.sdc.canvas.image')->isNew());
    $this->assertTrue($this->config('canvas.component.block.system_branding_block')->get('status'));
  }

  /**
   * Tests that older versions with digits only are kept.
   */
  public function testVersionWithDigitsOnly(): void {
    $id = 'block.system_branding_block';
    $this->container->get(ComponentSourceManager::class)->generateComponents();
    $component = Component::load($id);
    $this->assertInstanceOf(Component::class, $component);
    $settings = $component->getSettings();
    $versions = [$component->getActiveVersion()];
    foreach (['1234567890123456', '9876543210987654', 'abcdef0123456789', 'fedcba9876543210'] as $version) {
      $component->createVersion($version)->setSettings($settings)->save();
      array_unshift($versions, $version);
      $component = Component::load($id);
      $this->assertInstanceOf(Component::class, $component);
      $this->assertSame($versions, $component->getVersions());
    }
  }

  /**
   * Creates a layout with one component.
   */
  private function createLayout(string $component, string $version, array $inputs): void {
    ContentTemplate::create([
      'id' => 'node.event.full',
      'content_entity_type_id' => 'node',
      'content_entity_type_bundle' => 'event',
      'content_entity_type_view_mode' => 'full',
      'component_tree' => [
        [
          'uuid' => 'a1b2c3d4-0001-4a01-9a01-000000000001',
          'component_id' => $component,
          'component_version' => $version,
          'inputs' => $inputs,
        ],
      ],
    ])->save();
  }

  /**
   * Returns the current version of a component.
   */
  private function activeVersion(string $id): string {
    $this->container->get('entity_type.manager')->getStorage('component')->resetCache();
    $component = Component::load($id);
    $this->assertInstanceOf(Component::class, $component);
    return $component->getActiveVersion();
  }

  /**
   * Returns the version of the component stored in the layout.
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
