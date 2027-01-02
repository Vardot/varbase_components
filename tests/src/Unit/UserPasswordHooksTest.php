<?php

declare(strict_types=1);

namespace Drupal\Tests\varbase_components\Unit;

use Drupal\Core\Form\FormState;
use Drupal\Tests\UnitTestCase;
use Drupal\varbase_components\Hook\UserPasswordHooks;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the password of a new account when nobody typed one.
 */
#[Group('varbase_components')]
class UserPasswordHooksTest extends UnitTestCase {

  /**
   * Tests that a generated password has all kinds of characters.
   */
  public function testGeneratedPassword(): void {
    $passwords = [];
    for ($i = 0; $i < 100; $i++) {
      $password = UserPasswordHooks::generatePassword();
      $this->assertSame(16, \strlen($password));
      foreach (['/[a-z]/', '/[A-Z]/', '/[0-9]/', '/[^a-zA-Z0-9]/'] as $kind) {
        $this->assertSame(1, preg_match($kind, $password), "No match for $kind.");
      }
      $passwords[$password] = TRUE;
    }
    $this->assertCount(100, $passwords);
  }

  /**
   * Tests that only an empty password that may stay empty is filled in.
   */
  public function testSetPassword(): void {
    $form = ['#validate' => ['::validateForm'], 'account' => ['pass' => ['#required' => FALSE]]];
    (new UserPasswordHooks())->formUserRegisterFormAlter($form);
    $this->assertSame([[UserPasswordHooks::class, 'setPassword'], '::validateForm'], $form['#validate']);

    $set = function (array $form, string $typed): string {
      $form_state = (new FormState())->setValue('pass', $typed);
      UserPasswordHooks::setPassword($form, $form_state);
      return $form_state->getValue('pass');
    };
    $this->assertSame(16, \strlen($set($form, '')));
    $this->assertSame('typed', $set($form, 'typed'));
    $form['account']['pass']['#required'] = TRUE;
    $this->assertSame('', $set($form, ''));
    unset($form['account']['pass']);
    $this->assertSame('', $set($form, ''));
  }

}
