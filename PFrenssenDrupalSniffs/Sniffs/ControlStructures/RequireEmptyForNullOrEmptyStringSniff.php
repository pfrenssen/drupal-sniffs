<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Sniffs\ControlStructures;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use SlevomatCodingStandard\Helpers\FixerHelper;

/**
 * Requires empty() and !empty() for paired NULL and empty-string comparisons.
 *
 * Reports and fixes these conditions of if, elseif and while statements, in
 * either operand order:
 * - "$x === NULL || $x === ''" becomes "empty($x)".
 * - "$x !== NULL && $x !== ''" becomes "!empty($x)".
 * empty() also treats 0, '0', FALSE and [] as empty; suppress the sniff where
 * that difference matters.
 */
class RequireEmptyForNullOrEmptyStringSniff implements Sniff {

  /**
   * The error code of "$x === NULL || $x === ''".
   */
  public const string CODE_NULL_OR_EMPTY_STRING_COMPARISON = 'NullOrEmptyStringComparison';

  /**
   * The error code of "$x !== NULL && $x !== ''".
   */
  public const string CODE_NOT_NULL_AND_NOT_EMPTY_STRING_COMPARISON = 'NotNullAndNotEmptyStringComparison';

  /**
   * The maximum parenthesis depth of a condition that is inspected.
   */
  protected const int MAX_CONDITION_DEPTH = 64;

  /**
   * {@inheritdoc}
   */
  public function register(): array {
    return [
      T_IF,
      T_ELSEIF,
      T_WHILE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function process(File $phpcsFile, $stackPtr): void {
    $tokens = $phpcsFile->getTokens();
    $openPointer = $phpcsFile->findNext(Tokens::$emptyTokens, $stackPtr + 1, NULL, TRUE);
    if ($openPointer === FALSE || $tokens[$openPointer]['code'] !== T_OPEN_PARENTHESIS) {
      return;
    }

    $closePointer = $tokens[$openPointer]['parenthesis_closer'];
    $this->inspectConditionRange($phpcsFile, $openPointer + 1, $closePointer - 1, 0);
  }

  /**
   * Inspects a condition for adjacent NULL and empty-string comparisons.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $start
   *   The position of the first token of the condition.
   * @param int $end
   *   The position of the last token of the condition.
   * @param int $depth
   *   The parenthesis depth of the condition.
   */
  protected function inspectConditionRange(File $phpcsFile, int $start, int $end, int $depth): void {
    if ($start > $end || $depth > self::MAX_CONDITION_DEPTH) {
      return;
    }

    $tokens = $phpcsFile->getTokens();
    [$rangeStart, $rangeEnd, $unwrapPointer] = $this->normalizeConditionRange($tokens, $start, $end);
    if ($rangeStart > $rangeEnd) {
      return;
    }

    if ($unwrapPointer !== NULL) {
      $this->inspectConditionRange($phpcsFile, $rangeStart, $rangeEnd, $depth + 1);
      return;
    }

    $this->inspectNullEmptyPairSegments($phpcsFile, $tokens, $rangeStart, $rangeEnd, T_BOOLEAN_OR, FALSE);
    $this->inspectNullEmptyPairSegments($phpcsFile, $tokens, $rangeStart, $rangeEnd, T_BOOLEAN_AND, TRUE);

    $this->inspectParenthesizedSubconditions($phpcsFile, $tokens, $rangeStart, $rangeEnd, $depth);
  }

  /**
   * Reports paired NULL and empty-string comparisons joined by OR or AND.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param array<int, array<string, mixed>> $tokens
   *   The tokens of the file.
   * @param int $rangeStart
   *   The position of the first token of the condition.
   * @param int $rangeEnd
   *   The position of the last token of the condition.
   * @param int $booleanOperator
   *   T_BOOLEAN_OR or T_BOOLEAN_AND.
   * @param bool $notIdentical
   *   TRUE to look for !== comparisons, FALSE for === comparisons.
   */
  protected function inspectNullEmptyPairSegments(File $phpcsFile, array $tokens, int $rangeStart, int $rangeEnd, int $booleanOperator, bool $notIdentical): void {
    $segments = $this->splitTopLevelBooleanSegments($tokens, $rangeStart, $rangeEnd, $booleanOperator);

    for ($index = 0; $index < (count($segments) - 1); $index++) {
      $leftComparison = $this->parseNullOrEmptyComparison(
        $tokens,
        $segments[$index][0],
        $segments[$index][1],
        $notIdentical,
      );
      $rightComparison = $this->parseNullOrEmptyComparison(
        $tokens,
        $segments[$index + 1][0],
        $segments[$index + 1][1],
        $notIdentical,
      );
      $operand = $this->matchNullEmptyPair($leftComparison, $rightComparison);
      if ($operand === NULL) {
        continue;
      }

      $operatorPointer = $this->findTopLevelBooleanBetween(
        $tokens,
        $segments[$index][1],
        $segments[$index + 1][0],
        $booleanOperator,
      );
      $errorPointer = $operatorPointer ?? $segments[$index][0];

      if ($notIdentical) {
        $errorCode = self::CODE_NOT_NULL_AND_NOT_EMPTY_STRING_COMPARISON;
        $message = sprintf('Use !empty(%s) instead of separate not-NULL and not-empty-string comparisons.', $operand);
        $replacement = '!empty(' . $operand . ')';
      }
      else {
        $errorCode = self::CODE_NULL_OR_EMPTY_STRING_COMPARISON;
        $message = sprintf('Use empty(%s) instead of separate NULL and empty-string comparisons.', $operand);
        $replacement = 'empty(' . $operand . ')';
      }

      $fix = $phpcsFile->addFixableError($message, $errorPointer, $errorCode);
      if ($fix) {
        $phpcsFile->fixer->beginChangeset();
        FixerHelper::change($phpcsFile, $segments[$index][0], $segments[$index + 1][1], $replacement);
        $phpcsFile->fixer->endChangeset();
      }
    }
  }

  /**
   * Inspects the parenthesized parts of a condition.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param array<int, array<string, mixed>> $tokens
   *   The tokens of the file.
   * @param int $start
   *   The position of the first token of the condition.
   * @param int $end
   *   The position of the last token of the condition.
   * @param int $depth
   *   The parenthesis depth of the condition.
   */
  protected function inspectParenthesizedSubconditions(File $phpcsFile, array $tokens, int $start, int $end, int $depth): void {
    $parenDepth = 0;

    for ($pointer = $start; $pointer <= $end; $pointer++) {
      $code = $tokens[$pointer]['code'];
      if ($code === T_OPEN_PARENTHESIS) {
        // The caller unwraps parentheses around the whole range, so every
        // top-level pair here is a part of the range.
        if ($parenDepth === 0) {
          $this->inspectConditionRange($phpcsFile, $pointer + 1, $tokens[$pointer]['parenthesis_closer'] - 1, $depth + 1);
        }
        $parenDepth++;
        continue;
      }
      if ($code === T_CLOSE_PARENTHESIS) {
        $parenDepth--;
      }
    }
  }

  /**
   * Trims whitespace and one layer of wrapping parentheses.
   *
   * @param array<int, array<string, mixed>> $tokens
   *   The tokens of the file.
   * @param int $start
   *   The position of the first token of the range.
   * @param int $end
   *   The position of the last token of the range.
   *
   * @return array{0: int, 1: int, 2: int|null}
   *   The positions of the first and last token of the trimmed range, and the
   *   position of the removed opening parenthesis, or NULL when there is none.
   */
  protected function normalizeConditionRange(array $tokens, int $start, int $end): array {
    $rangeStart = $this->skipEmptyTokens($tokens, $start, $end, 1);
    $rangeEnd = $this->skipEmptyTokens($tokens, $rangeStart, $end, -1);
    if ($rangeStart > $rangeEnd) {
      return [$rangeStart, $rangeEnd, NULL];
    }

    if ($tokens[$rangeStart]['code'] !== T_OPEN_PARENTHESIS) {
      return [$rangeStart, $rangeEnd, NULL];
    }

    $matchingClose = $tokens[$rangeStart]['parenthesis_closer'];
    if ($matchingClose !== $rangeEnd) {
      return [$rangeStart, $rangeEnd, NULL];
    }

    return [
      $rangeStart + 1,
      $rangeEnd - 1,
      $rangeStart,
    ];
  }

  /**
   * Splits a range into segments separated by a top-level boolean operator.
   *
   * @param array<int, array<string, mixed>> $tokens
   *   The tokens of the file.
   * @param int $start
   *   The position of the first token of the range.
   * @param int $end
   *   The position of the last token of the range.
   * @param int $booleanOperator
   *   T_BOOLEAN_OR or T_BOOLEAN_AND.
   *
   * @return list<array{0: int, 1: int}>
   *   The positions of the first and last token of each segment.
   */
  protected function splitTopLevelBooleanSegments(array $tokens, int $start, int $end, int $booleanOperator): array {
    $start = $this->skipEmptyTokens($tokens, $start, $end, 1);
    $end = $this->skipEmptyTokens($tokens, $start, $end, -1);
    if ($start > $end) {
      return [];
    }

    $segments = [];
    $segmentStart = $start;
    $depth = 0;

    for ($pointer = $start; $pointer <= $end; $pointer++) {
      $code = $tokens[$pointer]['code'];
      if ($code === T_OPEN_PARENTHESIS) {
        $depth++;
        continue;
      }
      if ($code === T_CLOSE_PARENTHESIS) {
        $depth--;
        continue;
      }
      if ($depth !== 0 || $code !== $booleanOperator) {
        continue;
      }

      $segmentEnd = $this->skipEmptyTokens($tokens, $segmentStart, $pointer - 1, -1);
      if ($segmentStart <= $segmentEnd) {
        $segments[] = [$segmentStart, $segmentEnd];
      }
      $segmentStart = $this->skipEmptyTokens($tokens, $pointer + 1, $end, 1);
    }

    $segmentEnd = $this->skipEmptyTokens($tokens, $segmentStart, $end, -1);
    if ($segmentStart <= $segmentEnd) {
      $segments[] = [$segmentStart, $segmentEnd];
    }

    return $segments;
  }

  /**
   * Finds a top-level boolean operator between two segments.
   *
   * @param array<int, array<string, mixed>> $tokens
   *   The tokens of the file.
   * @param int $leftEnd
   *   The position of the last token of the left segment.
   * @param int $rightStart
   *   The position of the first token of the right segment.
   * @param int $booleanOperator
   *   T_BOOLEAN_OR or T_BOOLEAN_AND.
   *
   * @return int|null
   *   The position of the operator, or NULL when there is none.
   */
  protected function findTopLevelBooleanBetween(array $tokens, int $leftEnd, int $rightStart, int $booleanOperator): ?int {
    $depth = 0;
    for ($pointer = $leftEnd + 1; $pointer < $rightStart; $pointer++) {
      $code = $tokens[$pointer]['code'];
      if ($code === T_OPEN_PARENTHESIS) {
        $depth++;
        continue;
      }
      if ($code === T_CLOSE_PARENTHESIS) {
        $depth--;
        continue;
      }
      if ($depth === 0 && $code === $booleanOperator) {
        return $pointer;
      }
    }

    return NULL;
  }

  /**
   * Parses a segment as a comparison with NULL or an empty string.
   *
   * @param array<int, array<string, mixed>> $tokens
   *   The tokens of the file.
   * @param int $start
   *   The position of the first token of the segment.
   * @param int $end
   *   The position of the last token of the segment.
   * @param bool $notIdentical
   *   TRUE to look for a !== comparison, FALSE for a === comparison.
   *
   * @return array{operand: string, kind: string}|null
   *   The compared operand and the kind of value, "null" or "empty_string", or
   *   NULL when the segment is not such a comparison.
   */
  protected function parseNullOrEmptyComparison(array $tokens, int $start, int $end, bool $notIdentical): ?array {
    [$rangeStart, $rangeEnd] = $this->normalizeConditionRange($tokens, $start, $end);
    if ($rangeStart > $rangeEnd) {
      return NULL;
    }

    $comparisonPointer = NULL;
    $depth = 0;
    $comparisonCode = $notIdentical ? T_IS_NOT_IDENTICAL : T_IS_IDENTICAL;

    for ($pointer = $rangeStart; $pointer <= $rangeEnd; $pointer++) {
      $code = $tokens[$pointer]['code'];
      if ($code === T_OPEN_PARENTHESIS) {
        $depth++;
        continue;
      }
      if ($code === T_CLOSE_PARENTHESIS) {
        $depth--;
        continue;
      }
      if ($depth === 0 && $code === $comparisonCode) {
        $comparisonPointer = $pointer;
        break;
      }
    }

    if ($comparisonPointer === NULL) {
      return NULL;
    }

    $leftEnd = $this->skipEmptyTokens($tokens, $rangeStart, $comparisonPointer - 1, -1);
    $rightStart = $this->skipEmptyTokens($tokens, $comparisonPointer + 1, $rangeEnd, 1);
    if ($leftEnd < $rangeStart || $rightStart > $rangeEnd) {
      return NULL;
    }

    // The value is a single token on either side of the comparison.
    $kind = $rightStart === $rangeEnd ? $this->nullOrEmptyComparisonKind($tokens, $rangeEnd) : NULL;
    if ($kind !== NULL) {
      [$operandStart, $operandEnd] = [$rangeStart, $leftEnd];
    }
    else {
      $kind = $leftEnd === $rangeStart ? $this->nullOrEmptyComparisonKind($tokens, $rangeStart) : NULL;
      [$operandStart, $operandEnd] = [$rightStart, $rangeEnd];
    }
    if ($kind === NULL) {
      return NULL;
    }

    return [
      'operand' => $this->operandFingerprint($tokens, $operandStart, $operandEnd),
      'kind' => $kind,
    ];
  }

  /**
   * Determines whether a token is NULL or an empty string literal.
   *
   * @param array<int, array<string, mixed>> $tokens
   *   The tokens of the file.
   * @param int $pointer
   *   The position of the token.
   *
   * @return string|null
   *   "null", "empty_string", or NULL for any other token.
   */
  protected function nullOrEmptyComparisonKind(array $tokens, int $pointer): ?string {
    $code = $tokens[$pointer]['code'];
    if ($code === T_NULL) {
      return 'null';
    }
    if ($code === T_CONSTANT_ENCAPSED_STRING && $this->isEmptyStringLiteral($tokens[$pointer]['content'])) {
      return 'empty_string';
    }

    return NULL;
  }

  /**
   * Checks whether a string literal is empty.
   *
   * @param string $content
   *   The content of the string token, including its quotes.
   *
   * @return bool
   *   TRUE for '' and "".
   */
  protected function isEmptyStringLiteral(string $content): bool {
    if ($content === "''" || $content === '""') {
      return TRUE;
    }

    if (
      (str_starts_with($content, "'") && str_ends_with($content, "'"))
      || (str_starts_with($content, '"') && str_ends_with($content, '"'))
    ) {
      return trim($content, "'\"") === '';
    }

    return FALSE;
  }

  /**
   * Checks whether two comparisons test one operand for NULL and ''.
   *
   * @param array{operand: string, kind: string}|null $left
   *   The left comparison, as returned by ::parseNullOrEmptyComparison().
   * @param array{operand: string, kind: string}|null $right
   *   The right comparison, as returned by ::parseNullOrEmptyComparison().
   *
   * @return string|null
   *   The shared operand, or NULL when the comparisons do not form a pair.
   */
  protected function matchNullEmptyPair(?array $left, ?array $right): ?string {
    if ($left === NULL || $right === NULL) {
      return NULL;
    }
    if ($left['operand'] !== $right['operand']) {
      return NULL;
    }

    $kinds = [$left['kind'], $right['kind']];
    if (!in_array('null', $kinds, TRUE) || !in_array('empty_string', $kinds, TRUE)) {
      return NULL;
    }

    return $left['operand'];
  }

  /**
   * Returns the code of an operand without whitespace and comments.
   *
   * @param array<int, array<string, mixed>> $tokens
   *   The tokens of the file.
   * @param int $start
   *   The position of the first token of the operand.
   * @param int $end
   *   The position of the last token of the operand.
   *
   * @return string
   *   The operand, used to compare operands and in the replacement.
   */
  protected function operandFingerprint(array $tokens, int $start, int $end): string {
    $parts = [];
    for ($pointer = $start; $pointer <= $end; $pointer++) {
      if (isset(Tokens::$emptyTokens[$tokens[$pointer]['code']])) {
        continue;
      }
      $parts[] = $tokens[$pointer]['content'];
    }

    return implode('', $parts);
  }

  /**
   * Skips whitespace and comments in a range.
   *
   * @param array<int, array<string, mixed>> $tokens
   *   The tokens of the file.
   * @param int $start
   *   The position of the first token of the range.
   * @param int $end
   *   The position of the last token of the range.
   * @param int $direction
   *   Either 1 to search forward from $start, or -1 to search backward from
   *   $end.
   *
   * @return int
   *   The position of the first token found, or a position outside the range
   *   when the range holds only whitespace and comments.
   */
  protected function skipEmptyTokens(array $tokens, int $start, int $end, int $direction): int {
    if ($direction > 0) {
      for ($pointer = $start; $pointer <= $end; $pointer++) {
        if (!isset(Tokens::$emptyTokens[$tokens[$pointer]['code']])) {
          return $pointer;
        }
      }

      return $end + 1;
    }

    for ($pointer = $end; $pointer >= $start; $pointer--) {
      if (!isset(Tokens::$emptyTokens[$tokens[$pointer]['code']])) {
        return $pointer;
      }
    }

    return $start - 1;
  }

}
