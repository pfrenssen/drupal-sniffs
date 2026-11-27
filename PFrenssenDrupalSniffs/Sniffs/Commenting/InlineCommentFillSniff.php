<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;

/**
 * Detects inline comment lines that wrap before the line limit.
 *
 * Applies the rules of the doc comment fill sniff to a run of "//" comment
 * lines that start their line, follow each other without a blank line and share
 * their indentation. Comments that follow code on the same line are left alone.
 */
class InlineCommentFillSniff extends DocCommentFillSniff {

  /**
   * {@inheritdoc}
   */
  protected const string MESSAGE = 'Inline comment line is %s characters long; the next word "%s" fits within the %s character limit.';

  /**
   * {@inheritdoc}
   */
  public function register(): array {
    return [T_COMMENT];
  }

  /**
   * {@inheritdoc}
   */
  public function process(File $phpcsFile, $stackPtr): void {
    if (!$this->startsLine($phpcsFile, $stackPtr)) {
      return;
    }
    // The first comment of a run processes the whole run.
    $previous = $phpcsFile->findPrevious(T_WHITESPACE, $stackPtr - 1, NULL, TRUE);
    if ($previous !== FALSE && $this->continues($phpcsFile, $previous, $stackPtr)) {
      return;
    }

    $comments = [$stackPtr];
    $next = $phpcsFile->findNext(T_WHITESPACE, $stackPtr + 1, NULL, TRUE);
    while ($next !== FALSE && $this->continues($phpcsFile, end($comments), $next)) {
      $comments[] = $next;
      $next = $phpcsFile->findNext(T_WHITESPACE, $next + 1, NULL, TRUE);
    }
    if (count($comments) > 1) {
      $this->processLines($phpcsFile, $this->getCommentLines($phpcsFile, $comments));
    }
  }

  /**
   * Checks whether a token is a "//" comment that starts its line.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $pointer
   *   The position of the token.
   *
   * @return bool
   *   TRUE when the token is a "//" comment with only whitespace before it.
   */
  protected function startsLine(File $phpcsFile, int $pointer): bool {
    $tokens = $phpcsFile->getTokens();
    if ($tokens[$pointer]['code'] !== T_COMMENT || !str_starts_with($tokens[$pointer]['content'], '//')) {
      return FALSE;
    }
    $previous = $phpcsFile->findPrevious(T_WHITESPACE, $pointer - 1, NULL, TRUE);
    return $previous === FALSE || $tokens[$previous]['line'] < $tokens[$pointer]['line'];
  }

  /**
   * Checks whether a comment continues the comment on the line above it.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $previous
   *   The position of the comment on the line above.
   * @param int $next
   *   The position of the comment to check.
   *
   * @return bool
   *   TRUE when both are "//" comments that start their line, on consecutive
   *   lines and in the same column.
   */
  protected function continues(File $phpcsFile, int $previous, int $next): bool {
    $tokens = $phpcsFile->getTokens();
    return $this->startsLine($phpcsFile, $previous)
      && $this->startsLine($phpcsFile, $next)
      && $tokens[$next]['line'] === $tokens[$previous]['line'] + 1
      && $tokens[$next]['column'] === $tokens[$previous]['column'];
  }

  /**
   * Splits a run of inline comments into lines.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int[] $comments
   *   The positions of the comments, one per line.
   *
   * @return array
   *   The lines, in the format of ::getLines(), where the prefix is the
   *   indentation, the slashes and the spaces before the text.
   */
  protected function getCommentLines(File $phpcsFile, array $comments): array {
    $tokens = $phpcsFile->getTokens();
    $lines = [];
    foreach ($comments as $comment) {
      // The indentation is part of the line, so that a fix rewrites it along
      // with the comment.
      $pointer = $tokens[$comment]['column'] > 1 ? $comment - 1 : $comment;
      $raw = str_repeat(' ', $tokens[$comment]['column'] - 1) . rtrim($tokens[$comment]['content'], "\r\n");
      preg_match('/^(\s*\/\/( ?)( *))(.*?)\s*$/u', $raw, $matches);
      $lines[] = [
        'pointer' => $pointer,
        'last' => $comment,
        'prefix' => $matches[1],
        'length' => mb_strlen(rtrim($raw)),
        'indent' => strlen($matches[3]),
        'text' => $matches[4],
      ];
    }
    return $lines;
  }

}
