<?php

namespace Drupal\varbase_components\Canvas;

use Drupal\canvas\Plugin\Adapter\AdapterBase;
use Drupal\canvas\PropExpressions\StructuredData\EvaluationResult;
use Drupal\Core\Cache\CacheableMetadata;

/**
 * Turns a timestamp into the day it has in the time zone of the site.
 *
 * Canvas takes the day in UTC, which is the day before or after for some hours.
 *
 * @see \Drupal\canvas\Plugin\Adapter\UnixTimestampToDateAdapter
 * @see \Drupal\system\TimeZoneResolver
 */
final class SiteDateAdapter extends AdapterBase {

  /**
   * The timestamp.
   */
  protected int $unix;

  /**
   * {@inheritdoc}
   */
  public function adapt(): EvaluationResult {
    return new EvaluationResult(
      date('Y-m-d', $this->unix),
      (new CacheableMetadata())->addCacheContexts(['timezone']),
    );
  }

}
