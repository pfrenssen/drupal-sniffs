<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Sniffs\Classes;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Forbids private visibility.
 *
 * Drupal core declares class members protected, so that subclasses in contrib
 * and custom code can extend them.
 *
 * The fixer replaces private with protected. Private members are not inherited,
 * so a subclass that declares a member with the same name must be compatible
 * with it afterwards.
 */
class DisallowPrivateVisibilitySniff implements Sniff {

  /**
   * {@inheritdoc}
   */
  public function register(): array {
    return [
      T_PRIVATE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function process(File $phpcsFile, $stackPtr): void {
    $fix = $phpcsFile->addFixableError('Private visibility is forbidden. Use protected instead.', $stackPtr, 'PrivateForbidden');
    if ($fix) {
      $phpcsFile->fixer->replaceToken($stackPtr, 'protected');
    }
  }

}
