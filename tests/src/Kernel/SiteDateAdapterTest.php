<?php

declare(strict_types=1);

namespace Drupal\Tests\varbase_components\Kernel;

use Drupal\canvas\Plugin\AdapterManager;
use Drupal\KernelTests\KernelTestBase;
use Drupal\varbase_components\Hook\CanvasDateHooks;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the day that a Canvas content template shows for a timestamp.
 */
#[Group('varbase_components')]
#[RunTestsInSeparateProcesses]
class SiteDateAdapterTest extends KernelTestBase {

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
    'varbase_components',
  ];

  /**
   * Tests that the day depends on the time zone.
   */
  public function testDay(): void {
    $night = new \DateTime('2026-12-05 01:30', new \DateTimeZone('Asia/Amman'));
    foreach (['Asia/Amman' => '2026-12-05', 'America/New_York' => '2026-12-04'] as $zone => $day) {
      date_default_timezone_set($zone);
      $result = $this->container->get(AdapterManager::class)
        ->createInstance('unix_to_date')
        ->addInput('unix', $night->getTimestamp())
        ->adapt();
      $this->assertSame($day, $result->value);
      $this->assertContains('timezone', $result->getCacheContexts());
    }
  }

  /**
   * Tests that the adapter of another module stays.
   */
  public function testOtherAdapter(): void {
    $definitions = $other = ['unix_to_date' => ['class' => self::class]];
    (new CanvasDateHooks())->canvasAdapterManagerInfoAlter($definitions);
    $this->assertSame($other, $definitions);
  }

}
