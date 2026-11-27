<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Sniffs\Functions;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\FixerHelper;
use SlevomatCodingStandard\Helpers\SniffSettingsHelper;
use SlevomatCodingStandard\Helpers\TokenHelper;
use SlevomatCodingStandard\Sniffs\Functions\AbstractLineCall;

/**
 * Requires multiline calls to be collapsed when the single-line form fits.
 *
 * Unlike SlevomatCodingStandard.Functions.RequireSingleLineCall, array
 * arguments are not exempt. Calls with closures, comments, heredocs, multiline
 * strings or multiline nested calls in their arguments are left alone, as are
 * attributes and "new static()" in create() factory methods.
 */
class RequireCompactCallSniff extends AbstractLineCall {

  /**
   * The error code of a multiline call that fits on a single line.
   */
  public const string CODE_REQUIRED_COMPACT_CALL = 'RequiredCompactCall';

  /**
   * The maximum length of the single-line form, including indentation.
   *
   * Public, because PHP_CodeSniffer sets ruleset properties directly.
   */
  public int $maxLineLength = 120;

  /**
   * {@inheritdoc}
   */
  public function process(File $phpcsFile, $stackPtr): void {
    $this->maxLineLength = SniffSettingsHelper::normalizeInteger($this->maxLineLength);

    if (!$this->isCall($phpcsFile, $stackPtr)) {
      return;
    }

    if ($this->shouldBeSkipped($phpcsFile, $stackPtr)) {
      return;
    }

    if ($this->isAttributeCall($phpcsFile, $stackPtr)) {
      return;
    }

    // Late static bound constructors are exempt, so that factory methods that
    // implement ContainerInjectionInterface can follow the multiline standard.
    if ($this->isNewStaticConstructorCall($phpcsFile, $stackPtr)) {
      return;
    }

    $tokens = $phpcsFile->getTokens();

    $parenthesisOpenerPointer = TokenHelper::findNextEffective($phpcsFile, $stackPtr + 1);
    $parenthesisCloserPointer = $tokens[$parenthesisOpenerPointer]['parenthesis_closer'];

    if ($tokens[$parenthesisOpenerPointer]['line'] === $tokens[$parenthesisCloserPointer]['line']) {
      return;
    }

    if (TokenHelper::findNext(
      $phpcsFile,
      array_merge(TokenHelper::INLINE_COMMENT_TOKEN_CODES, Tokens::$heredocTokens),
      $parenthesisOpenerPointer + 1,
      $parenthesisCloserPointer,
    ) !== NULL) {
      return;
    }

    for ($i = $parenthesisOpenerPointer + 1; $i < $parenthesisCloserPointer; $i++) {
      if ($tokens[$i]['code'] !== T_CONSTANT_ENCAPSED_STRING && $tokens[$i]['code'] !== T_DOUBLE_QUOTED_STRING) {
        continue;
      }

      if (strpos($tokens[$i]['content'], $phpcsFile->eolChar) !== FALSE) {
        return;
      }
    }

    if (TokenHelper::findNext(
      $phpcsFile,
      [T_CLOSURE, T_FN],
      $parenthesisOpenerPointer + 1,
      $parenthesisCloserPointer,
    ) !== NULL) {
      return;
    }

    // Skip when a nested call in the argument list is itself multiline.
    $callSearchStartPointer = $parenthesisOpenerPointer + 1;
    while (TRUE) {
      $innerStringPointer = TokenHelper::findNext(
        $phpcsFile,
        TokenHelper::ONLY_NAME_TOKEN_CODES,
        $callSearchStartPointer,
        $parenthesisCloserPointer,
      );
      if ($innerStringPointer === NULL) {
        break;
      }

      $pointerAfterInnerString = TokenHelper::findNextEffective($phpcsFile, $innerStringPointer + 1);
      if ($pointerAfterInnerString !== NULL
        && $tokens[$pointerAfterInnerString]['code'] === T_OPEN_PARENTHESIS
      ) {
        $innerParenthesisOpenerPointer = $pointerAfterInnerString;
        $innerParenthesisCloserPointer = $tokens[$innerParenthesisOpenerPointer]['parenthesis_closer'];

        if ($tokens[$innerParenthesisOpenerPointer]['line'] !== $tokens[$innerParenthesisCloserPointer]['line']) {
          return;
        }

        $callSearchStartPointer = $innerParenthesisCloserPointer + 1;
        continue;
      }

      $callSearchStartPointer = $innerStringPointer + 1;
    }

    $lineStart = $this->getLineStart($phpcsFile, $parenthesisOpenerPointer);
    $call = $this->getCall($phpcsFile, $parenthesisOpenerPointer, $parenthesisCloserPointer);
    $lineEnd = $this->getLineEnd($phpcsFile, $parenthesisCloserPointer);

    $lineLength = strlen($lineStart . $call . $lineEnd);

    if ($lineLength > $this->maxLineLength) {
      return;
    }

    $previousPointer = TokenHelper::findPreviousEffective($phpcsFile, $stackPtr - 1);

    $name = ltrim($tokens[$stackPtr]['content'], '\\');

    if (in_array($tokens[$previousPointer]['code'], [T_OBJECT_OPERATOR, T_DOUBLE_COLON], TRUE)) {
      $error = sprintf('Call of method %s() should be placed on a single line.', $name);
    }
    elseif ($tokens[$previousPointer]['code'] === T_NEW) {
      $error = 'Constructor call should be placed on a single line.';
    }
    else {
      $error = sprintf('Call of function %s() should be placed on a single line.', $name);
    }

    $fix = $phpcsFile->addFixableError($error, $stackPtr, self::CODE_REQUIRED_COMPACT_CALL);

    if (!$fix) {
      return;
    }

    $phpcsFile->fixer->beginChangeset();

    FixerHelper::add($phpcsFile, $parenthesisOpenerPointer, $call);

    FixerHelper::removeBetween($phpcsFile, $parenthesisOpenerPointer, $parenthesisCloserPointer);

    $phpcsFile->fixer->endChangeset();
  }

  /**
   * Checks whether a call is a late static bound constructor call.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $stackPtr
   *   The position of the called name.
   *
   * @return bool
   *   TRUE for "new static(...)".
   */
  protected function isNewStaticConstructorCall(File $phpcsFile, int $stackPtr): bool {
    $tokens = $phpcsFile->getTokens();

    if ($tokens[$stackPtr]['code'] !== T_STATIC) {
      return FALSE;
    }

    $previousPointer = TokenHelper::findPreviousEffective($phpcsFile, $stackPtr - 1);

    return $previousPointer !== NULL && $tokens[$previousPointer]['code'] === T_NEW;
  }

  /**
   * Checks whether a call is the instantiation of a PHP attribute.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $stackPtr
   *   The position of the called name.
   *
   * @return bool
   *   TRUE when the name is inside an attribute.
   */
  protected function isAttributeCall(File $phpcsFile, int $stackPtr): bool {
    return isset($phpcsFile->getTokens()[$stackPtr]['attribute_opener']);
  }

  /**
   * Checks whether a call is nested in the arguments of another call.
   *
   * The outer call is checked as a whole, so nested calls are skipped.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $stringPointer
   *   The position of the called name.
   *
   * @return bool
   *   TRUE when the call is an argument of a call in the same function body.
   */
  protected function shouldBeSkipped(File $phpcsFile, int $stringPointer): bool {
    $tokens = $phpcsFile->getTokens();

    foreach (array_reverse(TokenHelper::findNextAll($phpcsFile, [T_OPEN_PARENTHESIS, T_FUNCTION], 0, $stringPointer)) as $pointer) {
      if ($tokens[$pointer]['code'] === T_FUNCTION) {
        if (array_key_exists('scope_closer', $tokens[$pointer]) && $tokens[$pointer]['scope_closer'] > $stringPointer) {
          return FALSE;
        }

        continue;
      }

      if ($tokens[$pointer]['parenthesis_closer'] < $stringPointer) {
        continue;
      }

      $pointerBeforeParenthesisOpener = TokenHelper::findPreviousEffective($phpcsFile, $pointer - 1);
      if ($pointerBeforeParenthesisOpener === NULL
        || $tokens[$pointerBeforeParenthesisOpener]['code'] !== T_STRING
      ) {
        continue;
      }

      return TRUE;
    }

    return FALSE;
  }

}
