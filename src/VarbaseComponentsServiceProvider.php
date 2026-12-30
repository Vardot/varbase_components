<?php

namespace Drupal\varbase_components;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\varbase_components\Form\FormErrorHandler;

/**
 * Lets a form show its errors at the fields only.
 */
class VarbaseComponentsServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    // Inline Form Errors is optional, and its own handler has the arguments.
    if (isset($container->getParameter('container.modules')['inline_form_errors'])) {
      $container->getDefinition('form_error_handler')->setClass(FormErrorHandler::class);
    }
  }

}
