<?php

declare(strict_types=1);

namespace Drupal\varbase_components\Hook;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Hook implementations for Varbase Components.
 */
class VarbaseComponentsHooks {

  public function __construct(
    protected RequestStack $requestStack,
    protected ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'media_oembed_iframe__remote_video__varbase_heroslider' => [
        'template' => 'media-oembed-iframe--remote-video--varbase-heroslider',
        'variables' => [
          'provider' => NULL,
          'media' => NULL,
        ],
      ],
    ];
  }

  /**
   * Implements hook_preprocess_HOOK() for the heroslider oEmbed iframe.
   */
  #[Hook('preprocess_media_oembed_iframe__remote_video__varbase_heroslider')]
  public function preprocessHerosliderIframe(array &$variables): void {
    $query = $this->requestStack->getCurrentRequest()->query;
    $variables['type'] = $query->get('type');
    $variables['provider'] = $query->get('provider');
    $variables['view_mode'] = $query->get('view_mode');
    $variables['base_path'] = base_path();
    $variables['varbase_components_path'] = $this->moduleExtensionList->getPath('varbase_components');
  }

  /**
   * Implements hook_library_info_alter().
   */
  #[Hook('library_info_alter')]
  public function libraryInfoAlter(array &$libraries, string $module): void {
    if ($module === 'sitewide_alert' && isset($libraries['init'])) {
      if (!in_array('core/components.varbase_components--alert', $libraries['init']['dependencies'] ?? [], TRUE)) {
        $libraries['init']['dependencies'][] = 'core/components.varbase_components--alert';
      }
      unset($libraries['init']['css']);
    }

    // Load components root and styles for CKEditor 5 styles.
    if ($module === 'ckeditor5' && isset($libraries['internal.drupal.ckeditor5.stylesheets'])) {
      $libraries['internal.drupal.ckeditor5.stylesheets']['dependencies'][] = 'varbase_components/ckeditor5-root';
      $libraries['internal.drupal.ckeditor5.stylesheets']['dependencies'][] = 'varbase_components/ckeditor5-styles';
    }

    // Swap Responsive Preview's Popper.js for the version shared with Vartheme BS5.
    if ($module === 'responsive_preview'
      && isset($libraries['drupal.responsive-preview']['js']['js/popperjs/popper.min.js'])) {
      unset($libraries['drupal.responsive-preview']['js']['js/popperjs/popper.min.js']);
      $libraries['drupal.responsive-preview']['dependencies'][] = 'varbase_components/popper-script';
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for field.
   */
  #[Hook('preprocess_field')]
  public function preprocessField(array &$variables): void {
    if (in_array($variables['field_type'], ['text_with_summary', 'text_long'], TRUE)) {
      $variables['#attached']['library'][] = 'varbase_components/ckeditor5-styles';
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for menu.
   */
  #[Hook('preprocess_menu')]
  public function preprocessMenu(array &$variables): void {
    if (!empty($variables['items'])) {
      $this->setMenuLevel($variables['items']);
    }
  }

  /**
   * Adds menu_link_level to each menu item, recursively.
   */
  protected function setMenuLevel(array &$menu_items, int $menu_level = 1): void {
    foreach ($menu_items as &$menu_item) {
      $menu_item['menu_link_level'] = $menu_level;
      if (!empty($menu_item['below'])) {
        $this->setMenuLevel($menu_item['below'], $menu_level + 1);
      }
    }
  }

}
