<?php

namespace Drupal\varbase_components\Hook;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\Element;

/**
 * Hook implementations for varbase_components.
 */
class VarbaseComponentsHooks {

  /**
   * The lists with an empty item, until the content templates are built.
   *
   * @var \Drupal\Core\Field\FieldItemListInterface[]
   */
  protected array $extendedLists = [];

  /**
   * Gets the Drupal Canvas components kept out of the component library.
   *
   * The list ships in the `hidden_canvas_components` setting of
   * `varbase_components.settings` (no settings UI): administrative and
   * duplicate components that content editors and site builders should not
   * place on pages — dashboard feeds, Project Browser blocks, AI
   * administration blocks, and the Webshare Share block and component that
   * duplicate the theme Share component. Drupal Canvas only lets the source
   * discovery compute the initial status of a Component config entity and
   * provides no alter hook for it, so the entity presave hook is the
   * supported way to set the initial status. Components on this list are
   * created disabled no matter when the module or recipe providing them gets
   * enabled. Only the initial status is enforced: a site builder can still
   * re-enable any of them manually.
   *
   * @return string[]
   *   The hidden Component config entity IDs.
   *
   * @see \Drupal\canvas\ComponentSource\ComponentSourceManager::generateComponents()
   * @see \Drupal\canvas\ComponentSource\ComponentCandidatesDiscoveryInterface::computeInitialComponentStatus()
   */
  public static function getHiddenCanvasComponents(): array {
    return \Drupal::config('varbase_components.settings')->get('hidden_canvas_components') ?? [];
  }

  /**
   * Creates hidden-list Drupal Canvas components disabled.
   *
   * @param \Drupal\Core\Entity\EntityInterface $component
   *   The Drupal Canvas Component config entity being saved.
   *
   * @see self::getHiddenCanvasComponents()
   */
  #[Hook('component_presave')]
  public function componentPresave(EntityInterface $component): void {
    if (!$component->isNew() || !$component->status()) {
      return;
    }
    if (\in_array($component->id(), self::getHiddenCanvasComponents(), TRUE)) {
      $component->disable();
    }
  }

  /**
   * Keeps an older version of a component when its hash has digits only.
   *
   * PHP turns such a hash into an integer key, and Canvas renumbers it when it
   * creates a new version. Pages with the older version break then, and a
   * recipe that changes the component stops.
   *
   * @param \Drupal\Core\Entity\EntityInterface $component
   *   The Drupal Canvas Component config entity being saved.
   *
   * @see https://git.drupalcode.org/project/canvas/-/work_items/3592628
   */
  #[Hook('component_presave')]
  public function keepComponentVersions(EntityInterface $component): void {
    $original = $component->getOriginal();
    if (!$original) {
      return;
    }
    $older = $original->get('versioned_properties');
    $versions = $component->get('versioned_properties');
    $known = $older + [$original->getActiveVersion() => TRUE];
    $lost = array_diff_key($older, $versions);
    $kept = [];
    foreach ($versions as $version => $properties) {
      $renumbered = \is_int($version) && !isset($known[$version]);
      $found = $renumbered ? array_search($properties, $lost, TRUE) : FALSE;
      if ($found !== FALSE) {
        unset($lost[$found]);
        $version = $found;
      }
      $kept[$version] = $properties;
    }
    if ($kept !== $versions) {
      $component->set('versioned_properties', $kept);
    }
  }

  /**
   * Disables the hidden-list Drupal Canvas components that already exist.
   *
   * Covers components created before this module got installed; components
   * created afterwards are created disabled by componentPresave().
   *
   * @see self::getHiddenCanvasComponents()
   */
  public static function disableHiddenComponents(): void {
    $entity_type_manager = \Drupal::entityTypeManager();
    if (!$entity_type_manager->hasDefinition('component')) {
      return;
    }
    $hidden = self::getHiddenCanvasComponents();
    if (empty($hidden)) {
      return;
    }
    $storage = $entity_type_manager->getStorage('component');
    foreach ($storage->loadMultiple($hidden) as $component) {
      if ($component->status()) {
        $component->disable()->save();
      }
    }
  }

  /**
   * Prepares global variables for all templates.
   *
   * @param array $variables
   *   An associative array containing variables for the template.
   */
  #[Hook('preprocess')]
  public function preprocess(array &$variables): void {
    // Get the default active theme.
    $variables['active_theme'] = \Drupal::config('system.theme')->get('default');
  }

  /**
   * Allows the example value of a date property in the configuration schema.
   *
   * Without it, the health check of Canvas calls a component with such a
   * property invalid.
   *
   * @param array $definitions
   *   The configuration schema definitions.
   *
   * @see https://www.drupal.org/project/canvas/issues/3530808
   */
  #[Hook('config_schema_info_alter')]
  public function configSchemaInfoAlter(array &$definitions): void {
    if (isset($definitions['field.value.datetime'])) {
      $definitions['field.value.datetime']['mapping']['value'] ??= [
        'type' => 'string',
        'label' => 'Value',
      ];
    }
  }

  /**
   * Leaves "Items per block" empty when a block uses the number of its view.
   *
   * Chaos Tools Views turns this list into a number field, but keeps its
   * default value "none". As that is not a number, Canvas refused to publish a
   * page once an editor had opened the settings of such a block.
   *
   * @param array $form
   *   The form.
   *
   * @see https://git.drupalcode.org/project/canvas/-/work_items/3592401
   */
  #[Hook('form_alter')]
  public function formAlter(array &$form): void {
    // Canvas shows the settings in one form, and validates them in another.
    $blocks = [['settings']];
    $instances = $form['canvas_component_props'] ?? [];
    foreach (Element::children($instances) as $uuid) {
      $blocks[] = ['canvas_component_props', $uuid, 'settings'];
    }
    foreach ($blocks as $parents) {
      $element = NestedArray::getValue($form, [...$parents, 'override', 'items_per_page']);
      if (is_array($element) && ($element['#type'] ?? '') === 'number' && ($element['#default_value'] ?? '') === 'none') {
        NestedArray::setValue($form, [...$parents, 'override', 'items_per_page', '#default_value'], '');
      }
    }
  }

  /**
   * Adds the missing item of a list field before a content template shows it.
   *
   * A component can show one item of a list field, such as the first category
   * of a blog post. Canvas fails when that item is missing, and visitors read
   * "Oops, something went wrong!" in its place. An empty item shows nothing.
   *
   * @param string $entity_type_id
   *   The entity type.
   * @param \Drupal\Core\Entity\EntityInterface[] $entities
   *   The entities to show.
   * @param \Drupal\Core\Entity\Display\EntityViewDisplayInterface[] $displays
   *   The displays by bundle. A content template takes the place of a display.
   *
   * @see https://git.drupalcode.org/project/canvas/-/work_items/3592632
   */
  #[Hook('entity_prepare_view')]
  public function entityPrepareView(string $entity_type_id, array $entities, array $displays): void {
    foreach ($displays as $bundle => $display) {
      if ($display->getEntityTypeId() !== 'content_template') {
        continue;
      }
      // Such as "ℹ︎␜entity:node:blog␝field_blog_categories␞0␟entity".
      preg_match_all('/␝(\w+)␞(\d+)␟/u', serialize($display->get('component_tree')), $links, PREG_SET_ORDER);
      foreach ($entities as $entity) {
        foreach ($links as [, $name, $delta]) {
          if ($entity->bundle() !== $bundle || !$entity->hasField($name)) {
            continue;
          }
          $items = $entity->get($name);
          while ($items->count() <= (int) $delta) {
            $items->appendItem();
            $this->extendedLists[] = $items;
          }
        }
      }
    }
  }

  /**
   * Removes the empty items once the content templates are built.
   */
  #[Hook('entity_view')]
  public function entityView(): void {
    foreach ($this->extendedLists as $items) {
      $items->filterEmptyItems();
    }
    $this->extendedLists = [];
  }

  /**
   * Heals stale component versions after a cache rebuild.
   *
   * Canvas regenerates SDC component versions during rebuild; varbase_components
   * is weighted to run after Canvas (see varbase_components_install()), so the
   * components are already current when this heals any config/content that still
   * pins an old version hash.
   */
  #[Hook('rebuild')]
  public function rebuild(): void {
    $this->healComponentVersions();
  }

  /**
   * Heals stale component versions after modules are installed.
   *
   * Covers a fresh Varbase build, where demo content and content templates are
   * imported with version hashes that may not match the freshly generated
   * components.
   *
   * @param array $modules
   *   The installed module machine names.
   * @param bool $is_syncing
   *   Whether the install is part of a configuration import.
   */
  #[Hook('modules_installed')]
  public function modulesInstalled(array $modules, bool $is_syncing): void {
    if ($is_syncing) {
      return;
    }
    $this->healComponentVersions();
  }

  /**
   * Heals stale component versions after a theme is installed.
   *
   * Covers generating and enabling a sub-theme, whose components get fresh
   * version hashes that authored/migrated content may not yet reference.
   *
   * @param array $themes
   *   The installed theme machine names.
   */
  #[Hook('themes_installed')]
  public function themesInstalled(array $themes): void {
    $this->healComponentVersions();
  }

  /**
   * Removes orphaned Canvas component configs when a theme is uninstalled.
   *
   * Canvas creates an `sdc.<theme>.<name>` component config entity for every
   * SDC the theme provides, but these are not theme-dependent config, so core
   * does not delete them when the theme is uninstalled (unlike page_region
   * configs). They linger as orphans (e.g. `canvas.component.sdc.vartheme_bs5.*`
   * after switching away from and uninstalling Vartheme BS5). Drupal forbids
   * uninstalling the default theme, and the theme-switch subscriber has already
   * migrated content/config to the new theme, so the uninstalled theme's
   * components are unreferenced and safe to remove.
   *
   * @param array $themes
   *   The uninstalled theme machine names.
   */
  #[Hook('themes_uninstalled')]
  public function themesUninstalled(array $themes): void {
    if (!\Drupal::moduleHandler()->moduleExists('canvas')) {
      return;
    }
    $entity_type_manager = \Drupal::entityTypeManager();
    if (!$entity_type_manager->hasDefinition('component')) {
      return;
    }

    try {
      $storage = $entity_type_manager->getStorage('component');
      foreach ($themes as $theme) {
        $ids = $storage->getQuery()
          ->accessCheck(FALSE)
          ->condition('id', 'sdc.' . $theme . '.', 'STARTS_WITH')
          ->execute();
        if (!empty($ids)) {
          $storage->delete($storage->loadMultiple($ids));
          \Drupal::logger('varbase_components')->info(
            'Removed @count orphaned Canvas component config(s) for uninstalled theme @theme.',
            ['@count' => count($ids), '@theme' => $theme]
          );
        }
      }
    }
    catch (\Throwable $e) {
      \Drupal::logger('varbase_components')->error('Orphaned Canvas component cleanup failed: @message', [
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Runs the idempotent component-version heal when Canvas is installed.
   */
  protected function healComponentVersions(): void {
    if (!\Drupal::moduleHandler()->moduleExists('canvas')) {
      return;
    }
    try {
      /** @var \Drupal\varbase_components\EventSubscriber\ActiveThemeChangeSubscriber $subscriber */
      $subscriber = \Drupal::service('varbase_components.active_theme_change_subscriber');
      $subscriber->heal();
      $subscriber->withdrawHiddenComponents();
    }
    catch (\Throwable $e) {
      \Drupal::logger('varbase_components')->error('Automatic component version heal failed: @message', [
        '@message' => $e->getMessage(),
      ]);
    }
  }

}
