<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Detects doc comment lines that wrap before the line limit.
 *
 * Drupal wraps comment text as close to 80 characters as possible. A line is
 * reported when the first word of the line below it would still fit. Lines are
 * only compared within a paragraph of running text: tag lines, list items, code
 * blocks, markup, multi-line type expressions and annotations are left alone,
 * as are lines whose text is indented differently from the next one.
 */
class DocCommentFillSniff implements Sniff {

  /**
   * The message of an underfilled line.
   */
  protected const string MESSAGE = 'Doc comment line is %s characters long; the next word "%s" fits within the %s character limit.';

  /**
   * The maximum line length, including indentation.
   *
   * Public, because PHP_CodeSniffer sets ruleset properties directly.
   */
  public int $lineLimit = 80;

  /**
   * {@inheritdoc}
   */
  public function register(): array {
    return [T_DOC_COMMENT_OPEN_TAG];
  }

  /**
   * {@inheritdoc}
   */
  public function process(File $phpcsFile, $stackPtr): void {
    $tokens = $phpcsFile->getTokens();
    $closer = $tokens[$stackPtr]['comment_closer'] ?? NULL;
    if ($closer === NULL || $tokens[$stackPtr]['line'] === $tokens[$closer]['line']) {
      return;
    }

    $this->processLines($phpcsFile, $this->getLines($phpcsFile, $stackPtr, $closer));
  }

  /**
   * Reports and fixes the underfilled lines of a comment.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param array $lines
   *   The lines of the comment, as returned by ::getLines().
   */
  protected function processLines(File $phpcsFile, array $lines): void {
    $inCode = FALSE;
    $typeDepth = 0;
    $previous = NULL;
    $fixed = FALSE;

    foreach ($lines as $line) {
      $text = $line['text'];

      // Doctrine annotations hold key-value pairs, not prose.
      if (preg_match('/^@[A-Z]\w*\(/', $text)) {
        return;
      }

      // Lines inside a code block or a multi-line type expression are not
      // prose, and neither is the line that opens or closes them.
      $skip = $inCode || $typeDepth > 0;
      if (preg_match('/^(@code|<code>|<pre>)/', $text)) {
        $inCode = TRUE;
        $skip = TRUE;
      }
      if (preg_match('/^(@endcode|<\/code>|<\/pre>)/', $text)) {
        $inCode = FALSE;
        $skip = TRUE;
      }
      if (str_starts_with($text, '@') || $typeDepth > 0) {
        $typeDepth += $this->getBracketBalance($text);
        $typeDepth = max(0, $typeDepth);
      }
      $line['skip'] = $skip;

      if ($previous !== NULL && $this->isUnderfilled($previous, $line)) {
        $word = strtok($text, ' ');
        $data = [$previous['length'], $word, $this->lineLimit];
        $fix = $phpcsFile->addFixableError(static::MESSAGE, $previous['pointer'], 'Underfilled', $data);
        // Each fix rewrites two lines, so the lines after it are compared again
        // in the next fixer loop rather than against stale content.
        if ($fix && !$fixed) {
          $this->fill($phpcsFile, $previous, $line);
          $fixed = TRUE;
        }
      }
      $previous = $line;
    }
  }

  /**
   * Splits a doc comment into its inner lines.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $opener
   *   The position of the doc comment opener.
   * @param int $closer
   *   The position of the doc comment closer.
   *
   * @return array
   *   The lines between the opener and the closer line, in order. Each line is
   *   an associative array with these keys:
   *   - pointer: The position of the first token on the line.
   *   - last: The position of the last token on the line.
   *   - prefix: The indentation, asterisk and spaces before the text.
   *   - length: The line length, including indentation.
   *   - indent: The number of spaces between "* " and the text.
   *   - text: The text after the asterisk, without indentation.
   */
  protected function getLines(File $phpcsFile, int $opener, int $closer): array {
    $tokens = $phpcsFile->getTokens();
    $contents = [];
    for ($i = $opener; $i < $closer; $i++) {
      $lineNumber = $tokens[$i]['line'];
      if (!isset($contents[$lineNumber])) {
        $contents[$lineNumber] = ['pointer' => $i, 'content' => ''];
      }
      $contents[$lineNumber]['last'] = $i;
      $contents[$lineNumber]['content'] .= $tokens[$i]['content'];
    }
    // The opener line carries no text in a multi-line doc comment.
    unset($contents[$tokens[$opener]['line']]);

    $lines = [];
    foreach ($contents as $content) {
      $raw = rtrim($content['content'], "\r\n");
      if (!preg_match('/^(\s*\*( ?)( *))(.*?)\s*$/u', $raw, $matches)) {
        continue;
      }
      $lines[] = [
        'pointer' => $content['pointer'],
        'last' => $content['last'],
        'prefix' => $matches[1],
        'length' => $tokens[$content['pointer']]['column'] - 1 + mb_strlen(rtrim($raw)),
        'indent' => strlen($matches[3]),
        'text' => $matches[4],
      ];
    }
    return $lines;
  }

  /**
   * Returns how many brackets a line opens minus how many it closes.
   *
   * @param string $text
   *   The line text.
   *
   * @return int
   *   The bracket balance.
   */
  protected function getBracketBalance(string $text): int {
    return preg_match_all('/[{<(\[]/', $text) - preg_match_all('/[}>)\]]/', $text);
  }

  /**
   * Checks whether the first word of the next line fits on the previous line.
   *
   * @param array $previous
   *   The previous line, as returned by ::getLines().
   * @param array $next
   *   The next line, as returned by ::getLines().
   *
   * @return bool
   *   TRUE when both lines are running text of the same paragraph and the first
   *   word of the next line fits on the previous one.
   */
  protected function isUnderfilled(array $previous, array $next): bool {
    if ($previous['skip'] || $next['skip'] || $previous['text'] === '' || $next['text'] === '') {
      return FALSE;
    }
    if ($previous['indent'] !== $next['indent']) {
      return FALSE;
    }
    // Tags start a new element, so a line break before or after one is
    // structural.
    if (str_starts_with($previous['text'], '@') || preg_match('/^\{?@/', $next['text'])) {
      return FALSE;
    }
    // A line ending in a colon introduces a list, example or table.
    if (str_ends_with($previous['text'], ':')) {
      return FALSE;
    }
    // List items, table rows and markup start on their own line.
    if (preg_match('/^([-*+|<]|\d+[.)])/', $next['text']) || preg_match('/^([-*+|<]|\d+[.)])/', $previous['text'])) {
      return FALSE;
    }
    $word = strtok($next['text'], ' ');
    return $previous['length'] + 1 + mb_strlen($word) <= $this->lineLimit;
  }

  /**
   * Moves as many words from the next line as fit onto the previous line.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being fixed.
   * @param array $previous
   *   The previous line, as returned by ::getLines().
   * @param array $next
   *   The next line, as returned by ::getLines().
   */
  protected function fill(File $phpcsFile, array $previous, array $next): void {
    $text = $previous['text'];
    $length = $previous['length'];
    $words = explode(' ', $next['text']);
    while ($words && $length + 1 + mb_strlen($words[0]) <= $this->lineLimit) {
      $word = array_shift($words);
      $text .= ' ' . $word;
      $length += 1 + mb_strlen($word);
    }

    $fixer = $phpcsFile->fixer;
    $fixer->beginChangeset();
    $this->replaceLine($phpcsFile, $previous, $previous['prefix'] . $text . $phpcsFile->eolChar);
    $remainder = trim(implode(' ', $words));
    $this->replaceLine($phpcsFile, $next, $remainder === '' ? '' : $next['prefix'] . $remainder . $phpcsFile->eolChar);
    $fixer->endChangeset();
  }

  /**
   * Replaces all tokens of a line with new content.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being fixed.
   * @param array $line
   *   The line, as returned by ::getLines().
   * @param string $content
   *   The new content of the line, including the line ending, or an empty
   *   string to remove the line.
   */
  protected function replaceLine(File $phpcsFile, array $line, string $content): void {
    $phpcsFile->fixer->replaceToken($line['pointer'], $content);
    for ($i = $line['pointer'] + 1; $i <= $line['last']; $i++) {
      $phpcsFile->fixer->replaceToken($i, '');
    }
  }

}
