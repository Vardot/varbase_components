<?php

declare(strict_types=1);

namespace Drupal\Tests\varbase_components\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the text filter that lets a wide table scroll.
 */
#[Group('varbase_components')]
#[RunTestsInSeparateProcesses]
class FilterResponsiveTableTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'filter', 'varbase_components'];

  /**
   * Tests that each table gets one box.
   */
  public function testProcess(): void {
    $filter = $this->container->get('plugin.manager.filter')->createInstance('varbase_components_responsive_table');
    $process = static fn (string $text): string => $filter->process($text, 'en')->getProcessedText();

    $table = '<table class="table table-striped"><caption>Figures</caption><tbody><tr><td>1</td></tr></tbody></table>';
    $box = '<div class="table-responsive" tabindex="0">' . $table . '</div>';
    $this->assertSame("<p>Before</p>$box<p>After</p>", $process("<p>Before</p>$table<p>After</p>"));
    $this->assertSame("$box<ul><li>$box</li></ul>", $process("$table<ul><li>$table</li></ul>"));

    // A table inside another table has no box of its own.
    $nested = str_replace('<td>1</td>', "<td>$table</td>", $table);
    $this->assertSame('<div class="table-responsive" tabindex="0">' . $nested . '</div>', $process($nested));

    // A box that is there already is enough.
    $this->assertSame($box, $process($box));
    $own = '<div class="card table-responsive-md">' . $table . '</div>';
    $this->assertSame($own, $process($own));

    $this->assertSame('<p>No <em>table</p>', $process('<p>No <em>table</p>'));
  }

}
