<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Requires @param and @return tags for parameters and non-void returns.
 *
 * Applies to functions that have a doc comment. Constructors, test methods of
 * test classes, functions in *.post_update.php files, and doc comments with
 * {@inheritdoc} or "Implements hook_" are exempt.
 */
class RequireFunctionDocTagsSniff implements Sniff {

  /**
   * Methods that skip @param / @return presence checks.
   */
  protected const array SPECIAL_METHODS = ['__construct'];

  /**
   * Returns tokens this sniff listens for.
   *
   * @return list<int|string>
   *   Token codes listened for by this sniff.
   */
  public function register(): array {
    return [T_FUNCTION];
  }

  /**
   * Processes a function token.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $stackPtr
   *   The position of the current token in the stack.
   */
  public function process(File $phpcsFile, $stackPtr): void {
    if (str_ends_with($phpcsFile->getFilename(), '.post_update.php')) {
      return;
    }

    $methodName = $phpcsFile->getDeclarationName($stackPtr);
    if ($methodName !== NULL && in_array($methodName, self::SPECIAL_METHODS, TRUE)) {
      return;
    }

    if ($methodName !== NULL && $this->isTestClassTestMethod($phpcsFile, $stackPtr, $methodName)) {
      return;
    }

    $commentStart = $this->findFunctionDocCommentStart($phpcsFile, $stackPtr);
    if ($commentStart === NULL) {
      return;
    }

    if ($this->docCommentExemptFromTagRequirements($phpcsFile, $commentStart)) {
      return;
    }

    $tokens = $phpcsFile->getTokens();
    $hasParam = FALSE;
    $hasReturn = FALSE;
    foreach ($tokens[$commentStart]['comment_tags'] as $tag) {
      if ($tokens[$tag]['content'] === '@param') {
        $hasParam = TRUE;
      }
      if ($tokens[$tag]['content'] === '@return') {
        $hasReturn = TRUE;
      }
    }

    $parameters = $phpcsFile->getMethodParameters($stackPtr);
    if ($parameters !== [] && $hasParam === FALSE) {
      $phpcsFile->addError('Doc comment is missing @param tags for one or more parameters', $stackPtr, 'MissingParam');
    }

    $returnType = $phpcsFile->getMethodProperties($stackPtr)['return_type'];
    if ($returnType !== '' && strtolower($returnType) !== 'void' && $hasReturn === FALSE) {
      $phpcsFile->addError(
        'Doc comment is missing an @return tag for a non-void return type',
        $stackPtr,
        'MissingReturn',
      );
    }
  }

  /**
   * Finds the doc comment opener for the function at the given pointer.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $stackPtr
   *   The position of the function token.
   *
   * @return int|null
   *   The comment opener pointer, or NULL when no function docblock is present.
   */
  protected function findFunctionDocCommentStart(File $phpcsFile, int $stackPtr): ?int {
    $tokens = $phpcsFile->getTokens();
    $ignore = Tokens::$methodPrefixes + Tokens::$phpcsCommentTokens;
    $ignore[T_WHITESPACE] = T_WHITESPACE;

    for ($commentEnd = ($stackPtr - 1); $commentEnd >= 0; $commentEnd--) {
      if (isset($ignore[$tokens[$commentEnd]['code']])) {
        continue;
      }

      if ($tokens[$commentEnd]['code'] === T_ATTRIBUTE_END
        && isset($tokens[$commentEnd]['attribute_opener']) === TRUE
      ) {
        $commentEnd = $tokens[$commentEnd]['attribute_opener'];
        continue;
      }

      if (self::tokenIsPhpstanComment($tokens[$commentEnd])) {
        continue;
      }

      break;
    }

    if ($tokens[$commentEnd]['code'] !== T_DOC_COMMENT_CLOSE_TAG) {
      return NULL;
    }

    $beforeCommentEnd = $phpcsFile->findPrevious(Tokens::$emptyTokens, ($commentEnd - 1), NULL, TRUE);
    if ($beforeCommentEnd !== FALSE
      && $tokens[$beforeCommentEnd]['line'] === $tokens[$commentEnd]['line']
    ) {
      return NULL;
    }

    return $tokens[$commentEnd]['comment_opener'];
  }

  /**
   * Whether @param / @return tags are not required for this doc comment.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $commentStart
   *   The doc comment opener pointer.
   *
   * @return bool
   *   TRUE for {@inheritdoc} or hook implementation comments.
   */
  protected function docCommentExemptFromTagRequirements(File $phpcsFile, int $commentStart): bool {
    $tokens = $phpcsFile->getTokens();
    $commentEnd = $tokens[$commentStart]['comment_closer'];

    for ($i = $commentStart; $i <= $commentEnd; $i++) {
      if ($tokens[$i]['code'] !== T_DOC_COMMENT_STRING) {
        continue;
      }

      $content = $tokens[$i]['content'];
      if (stripos($content, '{@inheritdoc}') !== FALSE) {
        return TRUE;
      }

      if (str_contains($content, 'Implements hook_')) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Whether a method is a test* method on a *Test class.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $stackPtr
   *   The position of the function token.
   * @param string $methodName
   *   The function name.
   *
   * @return bool
   *   TRUE for PHPUnit-style test methods in test classes.
   */
  protected function isTestClassTestMethod(File $phpcsFile, int $stackPtr, string $methodName): bool {
    if (!str_starts_with($methodName, 'test')) {
      return FALSE;
    }

    $classPtr = $phpcsFile->findPrevious(T_CLASS, ($stackPtr - 1));
    if ($classPtr === FALSE) {
      return FALSE;
    }

    $className = $phpcsFile->getDeclarationName($classPtr);
    if ($className === NULL) {
      return FALSE;
    }

    return str_ends_with($className, 'Test');
  }

  /**
   * Whether a token is a phpstan-ignore inline comment.
   *
   * @param array<string, mixed> $token
   *   The token to check.
   *
   * @return bool
   *   TRUE for phpstan control comments.
   */
  protected static function tokenIsPhpstanComment(array $token): bool {
    return $token['code'] === T_COMMENT && strpos($token['content'], ' @phpstan-') !== FALSE;
  }

}
