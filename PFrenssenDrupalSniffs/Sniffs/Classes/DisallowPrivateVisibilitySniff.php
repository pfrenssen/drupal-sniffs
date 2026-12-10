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
 * Members of final classes and enums are exempt: these cannot be subclassed, so
 * protected allows nothing that private does not.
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
    if ($this->isInSealedScope($phpcsFile, $stackPtr)) {
      return;
    }

    $fix = $phpcsFile->addFixableError('Private visibility is forbidden. Use protected instead.', $stackPtr, 'PrivateForbidden');
    if ($fix) {
      $phpcsFile->fixer->replaceToken($stackPtr, 'protected');
    }
  }

  /**
   * Checks whether a token belongs to a final class or an enum.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $stackPtr
   *   The position of the token in the stack.
   *
   * @return bool
   *   TRUE if the innermost class-like scope of the token is a final class or
   *   an enum, FALSE otherwise.
   */
  protected function isInSealedScope(File $phpcsFile, int $stackPtr): bool {
    $conditions = $phpcsFile->getTokens()[$stackPtr]['conditions'];
    foreach (array_reverse($conditions, TRUE) as $scopePtr => $scopeCode) {
      switch ($scopeCode) {
        case T_ENUM:
          return TRUE;

        case T_CLASS:
          return $phpcsFile->getClassProperties($scopePtr)['is_final'];

        case T_ANON_CLASS:
        case T_INTERFACE:
        case T_TRAIT:
          return FALSE;
      }
    }
    return FALSE;
  }

}
