<?php

declare(strict_types=1);

namespace Drupal\Tests\varbase_components\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;
use Drupal\views\Entity\View;
use Drupal\views\Views;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the lists of Views.
 */
#[Group('varbase_components')]
#[RunTestsInSeparateProcesses]
class ViewsListTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'field',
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
    $this->installConfig(['system', 'user']);
    Role::load('anonymous')->grantPermission('access content')->save();

    NodeType::create(['type' => 'episode', 'name' => 'Episode'])->save();
    foreach ([1, 2, 3] as $number) {
      Node::create(['type' => 'episode', 'title' => 'Episode ' . $number, 'status' => 1])->save();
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
   * Renders the list.
   */
  protected function renderList(): void {
    $build = Views::getView('episodes')->buildRenderable('page_1');
    $this->render($build);
  }

  /**
   * Creates a list with a filter and a pager.
   */
  protected function createView(): void {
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
              'title' => [
                'id' => 'title',
                'table' => 'node_field_data',
                'field' => 'title',
                'plugin_id' => 'field',
                'entity_type' => 'node',
                'entity_field' => 'title',
                'type' => 'string',
              ],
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
      ],
    ])->save();
    $this->container->get('router.builder')->rebuild();
  }

}
