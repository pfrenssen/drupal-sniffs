<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Sniffs\ControlStructures;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\FixerHelper;
use SlevomatCodingStandard\Helpers\SniffSettingsHelper;
use SlevomatCodingStandard\Helpers\TernaryOperatorHelper;
use SlevomatCodingStandard\Helpers\TokenHelper;

/**
 * Requires multiline ternaries to be collapsed when the single-line form fits.
 *
 * Short ternaries (?:), nested ternaries and ternaries with closures, comments,
 * heredocs or multiline strings are left alone.
 */
class RequireCompactTernarySniff implements Sniff {

  /**
   * The error code of a multiline ternary that fits on a single line.
   */
  public const string CODE_REQUIRED_COMPACT_TERNARY = 'RequiredCompactTernary';

  /**
   * The maximum length of the single-line form, including indentation.
   *
   * Public, because PHP_CodeSniffer sets ruleset properties directly.
   */
  public int $maxLineLength = 160;

  /**
   * {@inheritdoc}
   */
  public function register(): array {
    return [
      T_INLINE_THEN,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function process(File $phpcsFile, $stackPtr): void {
    $this->maxLineLength = SniffSettingsHelper::normalizeInteger($this->maxLineLength);

    $tokens = $phpcsFile->getTokens();
    $inlineThenPointer = $stackPtr;

    $nextPointer = TokenHelper::findNextEffective($phpcsFile, $inlineThenPointer + 1);
    if ($nextPointer === NULL || $tokens[$nextPointer]['code'] === T_INLINE_ELSE) {
      return;
    }

    $inlineElsePointer = TernaryOperatorHelper::getElsePointer($phpcsFile, $inlineThenPointer);
    if ($tokens[$inlineElsePointer]['code'] !== T_INLINE_ELSE) {
      return;
    }

    $startPointer = TernaryOperatorHelper::getStartPointer($phpcsFile, $inlineThenPointer);
    $inlineElseEndPointer = $this->getInlineElseEndPointer($phpcsFile, $inlineElsePointer);
    if ($inlineElseEndPointer === NULL) {
      return;
    }

    if ($tokens[$startPointer]['line'] === $tokens[$inlineElseEndPointer]['line']) {
      return;
    }

    if (TokenHelper::findNext(
      $phpcsFile,
      array_merge(TokenHelper::INLINE_COMMENT_TOKEN_CODES, Tokens::$heredocTokens),
      $startPointer,
      $inlineElseEndPointer,
    ) !== NULL) {
      return;
    }

    for ($i = $startPointer; $i <= $inlineElseEndPointer; $i++) {
      if ($tokens[$i]['code'] !== T_CONSTANT_ENCAPSED_STRING && $tokens[$i]['code'] !== T_DOUBLE_QUOTED_STRING) {
        continue;
      }

      if (strpos($tokens[$i]['content'], $phpcsFile->eolChar) !== FALSE) {
        return;
      }
    }

    if (TokenHelper::findNext(
      $phpcsFile,
      [T_CLOSURE, T_FN, T_INLINE_THEN],
      $inlineThenPointer + 1,
      $inlineElsePointer,
    ) !== NULL) {
      return;
    }

    $firstPointerOnLine = TokenHelper::findFirstTokenOnLine($phpcsFile, $startPointer);
    $pointerBeforeStart = TokenHelper::findPreviousEffective($phpcsFile, $startPointer - 1);
    $lineStart = $pointerBeforeStart !== NULL && $tokens[$pointerBeforeStart]['line'] === $tokens[$startPointer]['line']
      ? TokenHelper::getContent($phpcsFile, $firstPointerOnLine, $pointerBeforeStart)
      : '';
    $compactTernary = $this->getCompactTernary($phpcsFile, $startPointer, $inlineThenPointer, $inlineElsePointer, $inlineElseEndPointer);
    $lineEnd = $this->getLineEnd($phpcsFile, $inlineElseEndPointer);

    $lineLength = strlen($lineStart . $compactTernary . $lineEnd);

    if ($lineLength > $this->maxLineLength) {
      return;
    }

    $fix = $phpcsFile->addFixableError(
      'Ternary operator should be placed on a single line.',
      $inlineThenPointer,
      self::CODE_REQUIRED_COMPACT_TERNARY,
    );

    if (!$fix) {
      return;
    }

    $phpcsFile->fixer->beginChangeset();

    FixerHelper::change($phpcsFile, $startPointer, $inlineElseEndPointer, $compactTernary);

    $phpcsFile->fixer->endChangeset();
  }

  /**
   * Finds the last token of the else branch of a ternary.
   *
   * TernaryOperatorHelper::getEndPointer() is not used: after a fixer loop,
   * PHPCS can produce closing parentheses without "parenthesis_opener", which
   * makes it fail.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $inlineElsePointer
   *   The position of the ":" of the ternary.
   *
   * @return int|null
   *   The position of the last token of the else branch, or NULL when the end
   *   of the expression is not found.
   */
  protected function getInlineElseEndPointer(File $phpcsFile, int $inlineElsePointer): ?int {
    $tokens = $phpcsFile->getTokens();
    $depth = 0;

    for ($i = $inlineElsePointer + 1; $i < count($tokens); $i++) {
      $code = $tokens[$i]['code'];

      if (in_array($code, [T_OPEN_PARENTHESIS, T_OPEN_SHORT_ARRAY, T_OPEN_SQUARE_BRACKET], TRUE)) {
        $depth++;
        continue;
      }

      if (in_array($code, [T_CLOSE_PARENTHESIS, T_CLOSE_SHORT_ARRAY, T_CLOSE_SQUARE_BRACKET], TRUE)) {
        if ($depth === 0) {
          return TokenHelper::findPreviousEffective($phpcsFile, $i - 1);
        }

        $depth--;
        continue;
      }

      if ($depth === 0 && in_array($code, [T_SEMICOLON, T_COMMA, T_DOUBLE_ARROW, T_COLON, T_COALESCE], TRUE)) {
        return TokenHelper::findPreviousEffective($phpcsFile, $i - 1);
      }
    }

    return NULL;
  }

  /**
   * Builds the single-line form of a ternary.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $startPointer
   *   The position of the first token of the condition.
   * @param int $inlineThenPointer
   *   The position of the "?".
   * @param int $inlineElsePointer
   *   The position of the ":".
   * @param int $inlineElseEndPointer
   *   The position of the last token of the else branch.
   *
   * @return string
   *   The ternary on a single line, without the code before the condition.
   */
  protected function getCompactTernary(File $phpcsFile, int $startPointer, int $inlineThenPointer, int $inlineElsePointer, int $inlineElseEndPointer): string {
    $parts = [
      $this->getCompactSegment($phpcsFile, $startPointer, $inlineThenPointer - 1),
      '?',
      $this->getCompactSegment($phpcsFile, $inlineThenPointer + 1, $inlineElsePointer - 1),
      ':',
      $this->getCompactSegment($phpcsFile, $inlineElsePointer + 1, $inlineElseEndPointer),
    ];

    return trim(implode(' ', array_filter($parts, static fn (string $part): bool => $part !== '')));
  }

  /**
   * Collapses a range of tokens to a single line.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $startPointer
   *   The position of the first token.
   * @param int $endPointer
   *   The position of the last token.
   *
   * @return string
   *   The tokens with line breaks and indentation replaced by single spaces.
   */
  protected function getCompactSegment(File $phpcsFile, int $startPointer, int $endPointer): string {
    if ($endPointer < $startPointer) {
      return '';
    }

    $tokens = $phpcsFile->getTokens();
    $segment = '';

    for ($i = $startPointer; $i <= $endPointer; $i++) {
      if ($tokens[$i]['code'] === T_COMMA) {
        $nextPointer = TokenHelper::findNextEffective($phpcsFile, $i + 1);
        if ($nextPointer !== NULL && $tokens[$nextPointer]['code'] === T_WHITESPACE) {
          $segment .= ', ';
          continue;
        }
      }

      if ($tokens[$i]['code'] === T_WHITESPACE) {
        if ($tokens[$i]['content'] === $phpcsFile->eolChar) {
          if ($segment !== '' && !str_ends_with($segment, ' ')) {
            $segment .= ' ';
          }
          continue;
        }

        if ($tokens[$i]['column'] === 1) {
          continue;
        }
      }

      $segment .= $tokens[$i]['content'];
    }

    return trim($segment);
  }

  /**
   * Returns the code after the end of a ternary on the same line.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $pointer
   *   The position of the last token of the ternary.
   *
   * @return string
   *   The code from the last token of the ternary to the end of its line.
   */
  protected function getLineEnd(File $phpcsFile, int $pointer): string {
    $firstPointerOnNextLine = TokenHelper::findFirstTokenOnNextLine($phpcsFile, $pointer);

    return rtrim(TokenHelper::getContent($phpcsFile, $pointer, $firstPointerOnNextLine - 1));
  }

}
