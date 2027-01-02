<?php

declare(strict_types=1);

namespace Drupal\Tests\varbase_components\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;
use Drupal\views\Entity\View;
use Drupal\views\Views;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the lists and the feeds of Views.
 */
#[Group('varbase_components')]
#[RunTestsInSeparateProcesses]
class ViewsListTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'field',
    'file',
    'filter',
    'node',
    'system',
    'text',
    'user',
    'varbase_components',
    'views',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('file');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['system', 'user']);
    Role::load('anonymous')->grantPermission('access content')->save();

    NodeType::create(['type' => 'episode', 'name' => 'Episode'])->save();
    FieldStorageConfig::create(['field_name' => 'field_audio', 'entity_type' => 'node', 'type' => 'file'])->save();
    FieldConfig::create(['field_name' => 'field_audio', 'entity_type' => 'node', 'bundle' => 'episode'])->save();

    file_put_contents('public://episode.mp3', 'audio');
    $file = File::create(['uri' => 'public://episode.mp3', 'status' => 1]);
    $file->save();
    foreach ([1 => $file->id(), 2 => NULL, 3 => NULL] as $number => $audio) {
      Node::create(['type' => 'episode', 'title' => 'Episode ' . $number, 'status' => 1, 'field_audio' => $audio])->save();
    }
    $this->createView();
  }

  /**
   * Tests that the form and the pager of a list open it at its filters.
   */
  public function testListAnchor(): void {
    $anchor = '#views-exposed-form-episodes-page-1"';
    $this->renderList();
    $this->assertRaw('action="/episodes' . $anchor);
    $this->assertRaw('href="?page=1' . $anchor);

    // With AJAX the page stays where it is.
    $view = View::load('episodes');
    $display = &$view->getDisplay('default');
    $display['display_options']['use_ajax'] = TRUE;
    $view->save();
    $this->renderList();
    $this->assertRaw('action="/episodes"');
    $this->assertNoRaw($anchor);
  }

  /**
   * Tests that a feed of fields names the file of an item.
   */
  public function testFeedEnclosure(): void {
    $build = Views::getView('episodes')->preview('feed_1');
    $feed = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertSame(3, substr_count($feed, '<item>'));
    $this->assertSame(1, substr_count($feed, '<enclosure '));
    $this->assertMatchesRegularExpression('#<enclosure url="http[^"]+/episode\.mp3" length="5" type="audio/mpeg"#', $feed);
  }

  /**
   * Renders the list.
   */
  protected function renderList(): void {
    $build = Views::getView('episodes')->buildRenderable('page_1');
    $this->render($build);
  }

  /**
   * Creates a list with a filter and a pager, and a feed of fields.
   */
  protected function createView(): void {
    $field = static fn (string $name, string $type, string $table = 'node_field_data'): array => [
      'id' => $name,
      'table' => $table,
      'field' => $name,
      'plugin_id' => 'field',
      'entity_type' => 'node',
      'entity_field' => $name,
      'type' => $type,
    ];
    $row = [
      'title_field' => 'title',
      'link_field' => 'nid',
      'description_field' => 'title',
      'creator_field' => 'title',
      'date_field' => 'created',
      'guid_field_options' => ['guid_field' => 'nid', 'guid_field_is_permalink' => FALSE],
    ];
    View::create([
      'id' => 'episodes',
      'label' => 'Episodes',
      'base_table' => 'node_field_data',
      'base_field' => 'nid',
      'display' => [
        'default' => [
          'id' => 'default',
          'display_title' => 'Default',
          'display_plugin' => 'default',
          'display_options' => [
            'fields' => [
              'title' => $field('title', 'string'),
              'nid' => $field('nid', 'number_integer'),
              'created' => $field('created', 'timestamp'),
              'field_audio' => $field('field_audio', 'file_rss_enclosure', 'node__field_audio'),
            ],
            'filters' => [
              'title' => [
                'id' => 'title',
                'table' => 'node_field_data',
                'field' => 'title',
                'plugin_id' => 'string',
                'exposed' => TRUE,
                'expose' => ['identifier' => 'search', 'label' => 'Search'],
              ],
            ],
            'pager' => ['type' => 'full', 'options' => ['items_per_page' => 2]],
          ],
        ],
        'page_1' => [
          'id' => 'page_1',
          'display_title' => 'Page',
          'display_plugin' => 'page',
          'display_options' => ['path' => 'episodes'],
        ],
        'feed_1' => [
          'id' => 'feed_1',
          'display_title' => 'Feed',
          'display_plugin' => 'feed',
          'display_options' => [
            'path' => 'episodes/feed',
            'defaults' => ['pager' => FALSE],
            'pager' => ['type' => 'none'],
            'style' => ['type' => 'rss'],
            'row' => ['type' => 'rss_fields', 'options' => $row],
          ],
        ],
      ],
    ])->save();
    $this->container->get('router.builder')->rebuild();
  }

}
