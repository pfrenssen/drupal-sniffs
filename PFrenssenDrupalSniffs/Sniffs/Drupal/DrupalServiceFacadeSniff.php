<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Sniffs\Drupal;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires a typed variable for every service fetched with \Drupal::service().
 *
 * \Drupal::service() returns an untyped object, so static analysis and IDEs
 * cannot follow calls made on it. The sniff enforces the pattern Drupal core
 * uses in procedural code:
 * - Method chaining on the return value of \Drupal::service() is forbidden.
 * - An assignment of the return value to a variable requires an inline
 *   "@var Type $variable" doc comment on the line above.
 */
class DrupalServiceFacadeSniff implements Sniff {

  /**
   * The error code of a method call chained on \Drupal::service().
   */
  public const string CODE_CHAINED_METHOD_CALL = 'ChainedMethodCall';

  /**
   * The error code of an assignment without a preceding @var doc comment.
   */
  public const string CODE_MISSING_VAR_ANNOTATION = 'MissingVarAnnotation';

  /**
   * The error code of a doc comment without a matching @var tag.
   */
  public const string CODE_INVALID_VAR_ANNOTATION = 'InvalidVarAnnotation';

  /**
   * {@inheritdoc}
   */
  public function register(): array {
    return [
      T_OBJECT_OPERATOR,
      T_EQUAL,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function process(File $phpcsFile, $stackPtr): void {
    $tokens = $phpcsFile->getTokens();

    if ($tokens[$stackPtr]['code'] === T_OBJECT_OPERATOR) {
      $this->processChainedCall($phpcsFile, $stackPtr);
      return;
    }

    $this->processAssignment($phpcsFile, $stackPtr);
  }

  /**
   * Reports an object operator that directly follows \Drupal::service().
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $objectOperatorPtr
   *   The position of the object operator.
   */
  protected function processChainedCall(File $phpcsFile, int $objectOperatorPtr): void {
    $tokens = $phpcsFile->getTokens();
    $beforePtr = $this->findPreviousNonEmpty($phpcsFile, $objectOperatorPtr - 1);
    if ($beforePtr === NULL || $tokens[$beforePtr]['code'] !== T_CLOSE_PARENTHESIS) {
      return;
    }

    $openPtr = $tokens[$beforePtr]['parenthesis_opener'];
    if (!$this->isDrupalServiceCallClose($phpcsFile, $openPtr)) {
      return;
    }

    $phpcsFile->addError(
      'Do not chain method calls on \\Drupal::service(); assign the service to a typed variable first.',
      $objectOperatorPtr,
      self::CODE_CHAINED_METHOD_CALL,
    );
  }

  /**
   * Requires a @var doc comment before an assignment from \Drupal::service().
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $equalPtr
   *   The position of the assignment operator.
   */
  protected function processAssignment(File $phpcsFile, int $equalPtr): void {
    $tokens = $phpcsFile->getTokens();
    $rhsStartPtr = $this->findNextNonEmpty($phpcsFile, $equalPtr + 1);
    if ($rhsStartPtr === NULL) {
      return;
    }

    $serviceClosePtr = $this->resolveDrupalServiceCallEnd($phpcsFile, $rhsStartPtr);
    if ($serviceClosePtr === NULL) {
      return;
    }

    $afterServicePtr = $this->findNextNonEmpty($phpcsFile, $serviceClosePtr + 1);
    if ($afterServicePtr !== NULL && $tokens[$afterServicePtr]['code'] !== T_SEMICOLON) {
      return;
    }

    $variablePtr = $this->findSimpleAssignmentVariable($phpcsFile, $equalPtr);
    if ($variablePtr === NULL) {
      return;
    }

    $variableName = $tokens[$variablePtr]['content'];
    $docPtr = $this->findPrecedingDocComment($phpcsFile, $variablePtr);
    if ($docPtr === NULL) {
      $phpcsFile->addError(
        sprintf(
          'Assigning \\Drupal::service() to %s requires a preceding /** @var Type %s */ docblock.',
          $variableName,
          $variableName,
        ),
        $variablePtr,
        self::CODE_MISSING_VAR_ANNOTATION,
      );
      return;
    }

    $parsed = $this->parseVarAnnotation($this->getDocCommentContent($phpcsFile, $docPtr));
    if ($parsed === NULL) {
      $phpcsFile->addError(
        sprintf(
          'Docblock before %s must contain /** @var Type %s */.',
          $variableName,
          $variableName,
        ),
        $docPtr,
        self::CODE_INVALID_VAR_ANNOTATION,
      );
      return;
    }

    if ($parsed['variable'] !== $variableName) {
      $phpcsFile->addError(
        sprintf(
          '@var documents %s but the assignment uses %s.',
          $parsed['variable'],
          $variableName,
        ),
        $docPtr,
        self::CODE_INVALID_VAR_ANNOTATION,
      );
    }
  }

  /**
   * Checks whether a pair of parentheses holds the arguments of a service call.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $openPtr
   *   The position of the opening parenthesis.
   *
   * @return bool
   *   TRUE when the parentheses follow \Drupal::service.
   */
  protected function isDrupalServiceCallClose(File $phpcsFile, int $openPtr): bool {
    $tokens = $phpcsFile->getTokens();
    $servicePtr = $this->findPreviousNonEmpty($phpcsFile, $openPtr - 1);
    if ($servicePtr === NULL || $tokens[$servicePtr]['code'] !== T_STRING
      || strtolower($tokens[$servicePtr]['content']) !== 'service'
    ) {
      return FALSE;
    }

    $colonPtr = $this->findPreviousNonEmpty($phpcsFile, $servicePtr - 1);
    if ($colonPtr === NULL || $tokens[$colonPtr]['code'] !== T_DOUBLE_COLON) {
      return FALSE;
    }

    $drupalPtr = $this->findPreviousNonEmpty($phpcsFile, $colonPtr - 1);
    if ($drupalPtr === NULL || !$this->isDrupalClassToken($tokens[$drupalPtr])) {
      return FALSE;
    }

    return TRUE;
  }

  /**
   * Finds the end of a \Drupal::service() call that starts at a token.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $ptr
   *   The position of the first token of the expression.
   *
   * @return int|null
   *   The position of the closing parenthesis of the call, or NULL when the
   *   expression is not a \Drupal::service() call.
   */
  protected function resolveDrupalServiceCallEnd(File $phpcsFile, int $ptr): ?int {
    $tokens = $phpcsFile->getTokens();

    if ($tokens[$ptr]['code'] === T_OPEN_PARENTHESIS) {
      $innerPtr = $this->findNextNonEmpty($phpcsFile, $ptr + 1);
      if ($innerPtr === NULL) {
        return NULL;
      }
      $ptr = $innerPtr;
    }

    $drupalPtr = $this->resolveDrupalClassPointer($phpcsFile, $ptr);
    if ($drupalPtr === NULL) {
      return NULL;
    }
    $ptr = $drupalPtr;

    $colonPtr = $this->findNextNonEmpty($phpcsFile, $ptr + 1);
    if ($colonPtr === NULL || $tokens[$colonPtr]['code'] !== T_DOUBLE_COLON) {
      return NULL;
    }

    $servicePtr = $this->findNextNonEmpty($phpcsFile, $colonPtr + 1);
    if ($servicePtr === NULL || $tokens[$servicePtr]['code'] !== T_STRING
      || strtolower($tokens[$servicePtr]['content']) !== 'service'
    ) {
      return NULL;
    }

    $openPtr = $this->findNextNonEmpty($phpcsFile, $servicePtr + 1);
    if ($openPtr === NULL || $tokens[$openPtr]['code'] !== T_OPEN_PARENTHESIS) {
      return NULL;
    }

    return $tokens[$openPtr]['parenthesis_closer'];
  }

  /**
   * Finds the variable of a plain variable assignment.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $equalPtr
   *   The position of the assignment operator.
   *
   * @return int|null
   *   The position of the assigned variable, or NULL when the assignment is not
   *   to a plain variable, such as a property assignment.
   */
  protected function findSimpleAssignmentVariable(File $phpcsFile, int $equalPtr): ?int {
    $tokens = $phpcsFile->getTokens();
    $ptr = $this->findPreviousNonEmpty($phpcsFile, $equalPtr - 1);
    if ($ptr === NULL || $tokens[$ptr]['code'] !== T_VARIABLE) {
      return NULL;
    }

    $beforeVarPtr = $this->findPreviousNonEmpty($phpcsFile, $ptr - 1);
    if ($beforeVarPtr !== NULL && $tokens[$beforeVarPtr]['code'] === T_OBJECT_OPERATOR) {
      return NULL;
    }

    return $ptr;
  }

  /**
   * Finds the doc comment directly before an assigned variable.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $variablePtr
   *   The position of the assigned variable.
   *
   * @return int|null
   *   The position of the doc comment opener, or NULL when no doc comment
   *   precedes the variable.
   */
  protected function findPrecedingDocComment(File $phpcsFile, int $variablePtr): ?int {
    $tokens = $phpcsFile->getTokens();
    $ptr = $variablePtr - 1;

    while ($ptr >= 0) {
      $code = $tokens[$ptr]['code'];
      if ($code === T_WHITESPACE) {
        $ptr--;
        continue;
      }
      if (!$this->isDocCommentPart($code)) {
        return NULL;
      }

      return $this->findDocCommentOpener($phpcsFile, $ptr);
    }

    return NULL;
  }

  /**
   * Checks whether a token code belongs to a doc comment.
   *
   * @param int|string $code
   *   The token code.
   *
   * @return bool
   *   TRUE for any of the doc comment tokens.
   */
  protected function isDocCommentPart(int|string $code): bool {
    return $code === T_DOC_COMMENT
      || $code === T_DOC_COMMENT_OPEN_TAG
      || $code === T_DOC_COMMENT_CLOSE_TAG
      || $code === T_DOC_COMMENT_STAR
      || $code === T_DOC_COMMENT_WHITESPACE
      || $code === T_DOC_COMMENT_STRING
      || $code === T_DOC_COMMENT_TAG;
  }

  /**
   * Finds the opener of the doc comment that contains a token.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $ptr
   *   The position of a token in the doc comment.
   *
   * @return int
   *   The position of the doc comment opener.
   */
  protected function findDocCommentOpener(File $phpcsFile, int $ptr): int {
    $tokens = $phpcsFile->getTokens();

    while ($ptr >= 0 && $this->isDocCommentPart($tokens[$ptr]['code'])) {
      if ($tokens[$ptr]['code'] === T_DOC_COMMENT_OPEN_TAG || $tokens[$ptr]['code'] === T_DOC_COMMENT) {
        return $ptr;
      }
      $ptr--;
    }

    return $ptr + 1;
  }

  /**
   * Returns the text of a doc comment.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $openPtr
   *   The position of the doc comment opener.
   *
   * @return string
   *   The doc comment, from its opener to its closer.
   */
  protected function getDocCommentContent(File $phpcsFile, int $openPtr): string {
    $tokens = $phpcsFile->getTokens();

    if ($tokens[$openPtr]['code'] === T_DOC_COMMENT) {
      return $tokens[$openPtr]['content'];
    }

    $content = '';
    $ptr = $openPtr;
    while ($ptr < count($tokens) && $this->isDocCommentPart($tokens[$ptr]['code'])) {
      $content .= $tokens[$ptr]['content'];
      if ($tokens[$ptr]['code'] === T_DOC_COMMENT_CLOSE_TAG) {
        break;
      }
      $ptr++;
    }

    return $content;
  }

  /**
   * Finds the Drupal class name at the start of an expression.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $ptr
   *   The position of the first token of the expression.
   *
   * @return int|null
   *   The position of the Drupal class name, or NULL when the expression does
   *   not start with it.
   */
  protected function resolveDrupalClassPointer(File $phpcsFile, int $ptr): ?int {
    $tokens = $phpcsFile->getTokens();

    if ($this->isDrupalClassToken($tokens[$ptr])) {
      return $ptr;
    }

    if ($tokens[$ptr]['code'] !== T_NS_SEPARATOR) {
      return NULL;
    }

    $drupalPtr = $this->findNextNonEmpty($phpcsFile, $ptr + 1);
    if ($drupalPtr === NULL || !$this->isDrupalClassToken($tokens[$drupalPtr])) {
      return NULL;
    }

    return $drupalPtr;
  }

  /**
   * Checks whether a token is the name of the global Drupal class.
   *
   * @param array<string, mixed> $token
   *   The token.
   *
   * @return bool
   *   TRUE for "Drupal" and "\Drupal".
   */
  protected function isDrupalClassToken(array $token): bool {
    $code = $token['code'];
    if ($code !== T_STRING && $code !== T_NAME_FULLY_QUALIFIED) {
      return FALSE;
    }

    return strtolower(ltrim($token['content'], '\\')) === 'drupal';
  }

  /**
   * Parses the @var tag of a doc comment.
   *
   * @param string $docContent
   *   The doc comment.
   *
   * @return array{type: string, variable: string}|null
   *   The type and the variable name of the tag, or NULL when the doc comment
   *   has no @var tag with a variable name.
   */
  protected function parseVarAnnotation(string $docContent): ?array {
    if (!preg_match('/@var\s+(\S+)\s+(\$\w+)/', $docContent, $matches)) {
      return NULL;
    }

    return [
      'type' => $matches[1],
      'variable' => $matches[2],
    ];
  }

  /**
   * Finds the previous token that is not whitespace or a comment.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $start
   *   The position to start searching backward from.
   *
   * @return int|null
   *   The position of the token, or NULL when there is none.
   */
  protected function findPreviousNonEmpty(File $phpcsFile, int $start): ?int {
    $ptr = $phpcsFile->findPrevious(Tokens::$emptyTokens, $start, NULL, TRUE);
    if ($ptr === FALSE) {
      return NULL;
    }

    return $ptr;
  }

  /**
   * Finds the next token that is not whitespace or a comment.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $start
   *   The position to start searching forward from.
   *
   * @return int|null
   *   The position of the token, or NULL when there is none.
   */
  protected function findNextNonEmpty(File $phpcsFile, int $start): ?int {
    $ptr = $phpcsFile->findNext(Tokens::$emptyTokens, $start, NULL, TRUE);
    if ($ptr === FALSE) {
      return NULL;
    }

    return $ptr;
  }

}
