<?php

namespace Drupal\varbase_components\Hook;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\AdminContext;
use Drupal\views\Plugin\views\row\RssFields;
use Drupal\views\ViewExecutable;

/**
 * Hook implementations for the lists and feeds of Views.
 */
class VarbaseComponentsViewsHooks {

  public function __construct(
    protected AdminContext $adminContext,
  ) {}

  /**
   * Opens a list at its filters again after "Apply" and "Reset".
   */
  #[Hook('form_views_exposed_form_alter')]
  public function formViewsExposedFormAlter(array &$form, FormStateInterface $form_state): void {
    if ($anchor = $this->getFiltersAnchor($form_state->get('view'))) {
      $form['#action'] .= '#' . $anchor;
    }
  }

  /**
   * Tells the form and the pager of a list where the filters are.
   */
  #[Hook('preprocess_views_view')]
  public function preprocessViewsView(array &$variables): void {
    if (!$anchor = $this->getFiltersAnchor($variables['view'])) {
      return;
    }
    // The Views block of Chaos Tools sets the address after the form hook.
    if (!empty($variables['exposed']['#action'])) {
      $variables['exposed']['#action'] = strtok($variables['exposed']['#action'], '#') . '#' . $anchor;
    }
    if (!empty($variables['pager'])) {
      $variables['pager']['#anchor'] = $anchor;
    }
  }

  /**
   * Opens the next page of a list at its filters.
   */
  #[Hook('preprocess_pager')]
  public function preprocessPager(array &$variables): void {
    $anchor = $variables['pager']['#anchor'] ?? '';
    if ($anchor === '' || empty($variables['items'])) {
      return;
    }
    array_walk_recursive($variables['items'], static function (&$value, $key) use ($anchor): void {
      if ($key === 'href') {
        $value .= '#' . $anchor;
      }
    });
  }

  /**
   * Adds the file of an "RSS enclosure" field to each item of a feed.
   *
   * Core does this for feeds of whole posts only, not for feeds of fields.
   */
  #[Hook('views_post_render')]
  public function viewsPostRender(ViewExecutable $view, array &$output): void {
    if (!$view->rowPlugin instanceof RssFields) {
      return;
    }
    foreach ($view->field as $field) {
      if (($field->options['type'] ?? '') !== 'file_rss_enclosure') {
        continue;
      }
      foreach ($view->result as $index => $row) {
        $file = $field->getEntity($row)?->access('view') ? $field->getValue($row, 'entity') : NULL;
        $file = \is_array($file) ? reset($file) : $file;
        if ($file && $file->access('download')) {
          $output['#rows'][$index]['#row']->elements[] = [
            'key' => 'enclosure',
            'attributes' => [
              'url' => $file->createFileUrl(FALSE),
              'length' => $file->getSize(),
              'type' => $file->getMimeType(),
            ],
          ];
        }
      }
    }
  }

  /**
   * Gets the ID of the filters of a list, for lists that load a new page.
   *
   * A search is not a list: its form is at the top of the page.
   */
  protected function getFiltersAnchor(ViewExecutable $view): string {
    $is_list = $view->getBaseEntityType() && $view->display_handler->usesExposed();
    if (!$is_list || $view->ajaxEnabled() || $this->adminContext->isAdminRoute()) {
      return '';
    }
    return Html::cleanCssIdentifier('views_exposed_form-' . $view->id() . '-' . $view->current_display);
  }

}
