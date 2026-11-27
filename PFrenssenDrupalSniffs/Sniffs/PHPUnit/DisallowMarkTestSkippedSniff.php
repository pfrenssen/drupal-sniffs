<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Sniffs\PHPUnit;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Forbids markTestSkipped() in automated tests.
 */
class DisallowMarkTestSkippedSniff implements Sniff {

  /**
   * {@inheritdoc}
   */
  public function register(): array {
    return [T_STRING];
  }

  /**
   * {@inheritdoc}
   */
  public function process(File $phpcsFile, $stackPtr): void {
    $tokens = $phpcsFile->getTokens();
    if ($tokens[$stackPtr]['content'] !== 'markTestSkipped') {
      return;
    }

    $openParenthesisPointer = $phpcsFile->findNext(Tokens::$emptyTokens, $stackPtr + 1, NULL, TRUE);
    if ($openParenthesisPointer === FALSE || $tokens[$openParenthesisPointer]['code'] !== T_OPEN_PARENTHESIS) {
      return;
    }

    $phpcsFile->addError(
      'markTestSkipped() is forbidden in tests; fix the test setup or fixture instead.',
      $stackPtr,
      'Forbidden',
    );
  }

}
