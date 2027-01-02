<?php

namespace Drupal\varbase_components\Hook;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for the phone number of a webform.
 */
class PhoneNumberHooks {

  public function __construct(
    protected ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * Adds the country code to the phone number that a webform sends.
   *
   * @param array $libraries
   *   The libraries.
   * @param string $extension
   *   The extension that has these libraries.
   */
  #[Hook('library_info_alter')]
  public function libraryInfoAlter(array &$libraries, string $extension): void {
    if ($extension === 'webform' && isset($libraries['webform.element.telephone'])) {
      $path = $this->moduleExtensionList->getPath('varbase_components');
      // After the script of Webform, which builds the field.
      $libraries['webform.element.telephone']['js']["/$path/js/phone-number.js"] = [];
    }
  }

}
