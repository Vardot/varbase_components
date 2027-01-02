<?php

namespace Drupal\varbase_components\Plugin\Filter;

use Drupal\Component\Utility\Html;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;

/**
 * Puts the tables of a text into the box of Bootstrap that scrolls.
 */
#[Filter(
  id: 'varbase_components_responsive_table',
  title: new TranslatableMarkup('Scroll wide tables'),
  description: new TranslatableMarkup('Lets a table that is wider than the screen scroll sideways.'),
  type: FilterInterface::TYPE_TRANSFORM_REVERSIBLE,
)]
class FilterResponsiveTable extends FilterBase {

  /**
   * {@inheritdoc}
   */
  public function process($text, $langcode) {
    $result = new FilterProcessResult($text);
    if (stripos($text, '<table') === FALSE) {
      return $result;
    }

    $dom = Html::load($text);
    // A table inside another table, or with a box already, stays as it is.
    $tables = (new \DOMXPath($dom))->query('//table[not(ancestor::table)][not(ancestor::*[contains(@class, "table-responsive")])]');
    foreach ($tables as $table) {
      $box = $dom->createElement('div');
      $box->setAttribute('class', 'table-responsive');
      // The keyboard can only scroll a box that takes the focus.
      $box->setAttribute('tabindex', '0');
      $table->replaceWith($box);
      $box->append($table);
    }

    return $result->setProcessedText(Html::serialize($dom));
  }

}
