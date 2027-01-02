<?php

namespace Drupal\varbase_components\Hook;

use Drupal\Component\Utility\Crypt;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for the password of a new account.
 */
class UserPasswordHooks {

  /**
   * Fills in an empty password before a password policy checks it.
   *
   * Drupal CMS Helper lets an administrator leave the password empty and fills
   * in a random one, but that one often has no special character.
   *
   * @param array $form
   *   The form to add an account.
   *
   * @see \Drupal\drupal_cms_helper\Hook\FormHooks::setPassword()
   */
  #[Hook('form_user_register_form_alter')]
  public function formUserRegisterFormAlter(array &$form): void {
    array_unshift($form['#validate'], [self::class, 'setPassword']);
  }

  /**
   * Form validation handler: sets a random password where it may stay empty.
   *
   * @param array $form
   *   The form to add an account.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The state of the form.
   */
  public static function setPassword(array &$form, FormStateInterface $form_state): void {
    $optional = isset($form['account']['pass']) && empty($form['account']['pass']['#required']);
    if ($optional && !$form_state->getValue('pass')) {
      $form_state->setValue('pass', self::generatePassword());
    }
  }

  /**
   * Generates a random password with all kinds of characters.
   *
   * @return string
   *   The password.
   */
  public static function generatePassword(): string {
    do {
      $password = Crypt::randomBytesBase64(12);
    } while (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[_-])/', $password));
    return $password;
  }

}
