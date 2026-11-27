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
    $phpcsFile->addError('Private visibility is forbidden. Use protected instead.', $stackPtr, 'PrivateForbidden');
  }

}
