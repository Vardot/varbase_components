<?php

declare(strict_types=1);

namespace Drupal\Tests\varbase_components\Kernel;

use Drupal\canvas\ComponentSource\ComponentSourceManager;
use Drupal\canvas\Entity\Component;
use Drupal\canvas\Entity\ContentTemplate;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests a content template that shows one item of a list field.
 */
#[Group('varbase_components')]
#[RunTestsInSeparateProcesses]
class EmptyListFieldTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'editor',
    'ckeditor5',
    'file',
    'image',
    'link',
    'options',
    'datetime',
    'path',
    'path_alias',
    'media',
    'node',
    'canvas',
    'canvas_test_sdc',
    'varbase_components',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'node', 'canvas']);
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('path_alias');
    $this->installSchema('node', ['node_access']);
    $this->setUpCurrentUser([], ['access content']);

    NodeType::create(['type' => 'event', 'name' => 'Event'])->save();
    FieldStorageConfig::create([
      'field_name' => 'field_labels',
      'entity_type' => 'node',
      'type' => 'string',
      'cardinality' => FieldStorageDefinitionInterface::CARDINALITY_UNLIMITED,
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_labels',
      'entity_type' => 'node',
      'bundle' => 'event',
    ])->save();

    $this->container->get(ComponentSourceManager::class)->generateComponents();
    $hero = Component::load('sdc.canvas_test_sdc.my-hero');
    $this->assertInstanceOf(Component::class, $hero);
    ContentTemplate::create([
      'id' => 'node.event.full',
      'content_entity_type_id' => 'node',
      'content_entity_type_bundle' => 'event',
      'content_entity_type_view_mode' => 'full',
      'status' => TRUE,
      'component_tree' => [
        [
          'uuid' => 'a1b2c3d4-0001-4a01-9a01-000000000001',
          'component_id' => $hero->id(),
          'component_version' => $hero->getActiveVersion(),
          'inputs' => [
            'heading' => 'The title of the hero',
            'subheading' => [
              'sourceType' => 'entity-field',
              'expression' => 'ℹ︎␜entity:node:event␝field_labels␞1␟value',
            ],
            'cta1href' => ['uri' => 'https://example.com', 'options' => []],
          ],
        ],
      ],
    ])->save();
  }

  /**
   * Tests lists with no item, with too few items, and with enough of them.
   */
  public function testMissingItem(): void {
    $this->assertHero('', []);
    $this->assertHero('', ['Music']);
    $this->assertHero('Dance', ['Music', 'Dance']);
  }

  /**
   * Asserts the hero of an event with the given labels.
   *
   * @param string $expected
   *   The expected subheading.
   * @param string[] $labels
   *   The labels of the event.
   */
  protected function assertHero(string $expected, array $labels): void {
    $node = Node::create(['type' => 'event', 'title' => 'Open day', 'field_labels' => $labels]);
    $node->save();
    $build = $this->container->get('entity_type.manager')->getViewBuilder('node')->view($node);
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringNotContainsString('something went wrong', $html);
    $this->assertStringContainsString('The title of the hero', $html);
    $this->assertStringContainsString('<p class="my-hero__subheading">' . $expected . '</p>', $html);
    // The entity stays as it was.
    $this->assertCount(count($labels), $node->get('field_labels'));
  }

}
