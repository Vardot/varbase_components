<?php

namespace Drupal\varbase_components\Hook;

use Drupal\canvas\Plugin\Adapter\UnixTimestampToDateAdapter;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\varbase_components\Canvas\SiteDateAdapter;

/**
 * Hook implementations for the dates of Canvas content templates.
 */
class CanvasDateHooks {

  /**
   * Shows dates in the time zone of the site, as long as Canvas takes UTC.
   *
   * @param array $definitions
   *   The adapters of Canvas.
   */
  #[Hook('canvas_adapter_manager_info_alter')]
  public function canvasAdapterManagerInfoAlter(array &$definitions): void {
    $definition = $definitions['unix_to_date'] ?? [];
    if (($definition['class'] ?? NULL) !== UnixTimestampToDateAdapter::class) {
      return;
    }
    try {
      $result = (new UnixTimestampToDateAdapter([], 'unix_to_date', $definition))->addInput('unix', 0)->adapt();
      // A fixed Canvas names the time zone in the cache contexts.
      $fixed = in_array('timezone', $result->getCacheContexts(), TRUE);
    }
    catch (\Throwable) {
      // Canvas has changed this adapter.
      return;
    }
    if (!$fixed) {
      $definitions['unix_to_date']['class'] = SiteDateAdapter::class;
    }
  }

}
