<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Sniffs\PHPUnit;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Forbids creating user roles in ExistingSite tests.
 *
 * Modules such as Admin Toolbar Extra Tools rebuild all menu links whenever a
 * role is saved or deleted, which makes each role a test creates cost seconds.
 * ExistingSite tests of Drupal Test Traits run against the configuration of the
 * site, so a test user gets one of the roles the site defines. The sniff checks
 * files in tests/src/ExistingSite* directories only, because Kernel and
 * Functional tests run on a fresh installation that has no roles to reuse.
 */
class DisallowRoleCreationInExistingSiteTestsSniff implements Sniff {

  /**
   * The guidance shown for every violation.
   */
  protected const string MESSAGE = 'Do not create roles in ExistingSite tests; give the user a role of the site with $this->createUser([], NULL, FALSE, [\'roles\' => [...]]).';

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
    if (preg_match('@/tests/src/ExistingSite[^/]*/@', str_replace('\\', '/', $phpcsFile->getFilename())) !== 1) {
      return;
    }
    $tokens = $phpcsFile->getTokens();
    $open = $phpcsFile->findNext(Tokens::$emptyTokens, $stackPtr + 1, NULL, TRUE);
    if ($open === FALSE || $tokens[$open]['code'] !== T_OPEN_PARENTHESIS || !isset($tokens[$open]['parenthesis_closer'])) {
      return;
    }
    $operator = $phpcsFile->findPrevious(Tokens::$emptyTokens, $stackPtr - 1, NULL, TRUE);
    if ($operator === FALSE || !in_array($tokens[$operator]['code'], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON], TRUE)) {
      return;
    }

    switch (strtolower($tokens[$stackPtr]['content'])) {
      case 'createrole':
        $phpcsFile->addError(self::MESSAGE, $stackPtr, 'CreateRole');
        break;

      case 'createadminrole':
        $phpcsFile->addError(self::MESSAGE, $stackPtr, 'CreateAdminRole');
        break;

      case 'grantpermissions':
        $phpcsFile->addError(self::MESSAGE, $stackPtr, 'GrantPermissions');
        break;

      case 'create':
        $class = $phpcsFile->findPrevious(Tokens::$emptyTokens, $operator - 1, NULL, TRUE);
        if ($tokens[$operator]['code'] === T_DOUBLE_COLON && $class !== FALSE && $tokens[$class]['content'] === 'Role') {
          $phpcsFile->addError(self::MESSAGE, $stackPtr, 'RoleCreate');
        }
        break;

      case 'createuser':
        $this->checkUserArguments($phpcsFile, $stackPtr, $open, 0, 2, 'CreateUser');
        break;

      case 'setupcurrentuser':
        $this->checkUserArguments($phpcsFile, $stackPtr, $open, 1, 2, 'SetUpCurrentUser');
        break;
    }
  }

  /**
   * Reports a user creation call that passes permissions or requests an admin.
   *
   * UserCreationTrait creates a role for the permissions passed to createUser()
   * and setUpCurrentUser(), and an admin role when their $admin argument is
   * TRUE.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $stackPtr
   *   The position of the method name.
   * @param int $open
   *   The position of the opening parenthesis of the call.
   * @param int $permissionsPosition
   *   The zero-based position of the $permissions parameter.
   * @param int $adminPosition
   *   The zero-based position of the $admin parameter.
   * @param string $codePrefix
   *   The prefix of the error codes.
   */
  protected function checkUserArguments(File $phpcsFile, int $stackPtr, int $open, int $permissionsPosition, int $adminPosition, string $codePrefix): void {
    $arguments = $this->getArguments($phpcsFile, $open);
    $permissions = $this->findArgument($arguments, $permissionsPosition, 'permissions');
    if ($permissions !== NULL && !$this->isEmptyArray($phpcsFile, $permissions)) {
      $phpcsFile->addError(self::MESSAGE, $stackPtr, $codePrefix . 'WithPermissions');
    }
    $admin = $this->findArgument($arguments, $adminPosition, 'admin');
    if ($admin !== NULL && !in_array($phpcsFile->getTokens()[$admin[0]]['code'], [T_FALSE, T_NULL], TRUE)) {
      $phpcsFile->addError(self::MESSAGE, $stackPtr, $codePrefix . 'AsAdmin');
    }
  }

  /**
   * Returns the arguments of a call.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param int $open
   *   The position of the opening parenthesis of the call.
   *
   * @return list<array{name: string|null, start: int, end: int}>
   *   The arguments in call order. "name" is the parameter name of a named
   *   argument, "start" and "end" are the positions of the first and last
   *   non-empty token of the value.
   */
  protected function getArguments(File $phpcsFile, int $open): array {
    $tokens = $phpcsFile->getTokens();
    $close = $tokens[$open]['parenthesis_closer'];
    $arguments = [];
    $start = $open + 1;
    for ($i = $start; $i <= $close; $i++) {
      if ($i !== $close && $tokens[$i]['code'] !== T_COMMA) {
        if (isset($tokens[$i]['parenthesis_opener'], $tokens[$i]['parenthesis_closer']) && $tokens[$i]['parenthesis_opener'] === $i) {
          $i = $tokens[$i]['parenthesis_closer'];
        }
        elseif (isset($tokens[$i]['bracket_opener'], $tokens[$i]['bracket_closer']) && $tokens[$i]['bracket_opener'] === $i) {
          $i = $tokens[$i]['bracket_closer'];
        }
        continue;
      }
      $first = $phpcsFile->findNext(Tokens::$emptyTokens, $start, $i, TRUE);
      $start = $i + 1;
      // A trailing comma leaves nothing after it.
      if ($first === FALSE) {
        continue;
      }
      $name = NULL;
      if ($tokens[$first]['code'] === T_PARAM_NAME) {
        $name = $tokens[$first]['content'];
        $colon = $phpcsFile->findNext(Tokens::$emptyTokens, $first + 1, $i, TRUE);
        $first = $phpcsFile->findNext(Tokens::$emptyTokens, $colon + 1, $i, TRUE);
      }
      $arguments[] = [
        'name' => $name,
        'start' => $first,
        'end' => $phpcsFile->findPrevious(Tokens::$emptyTokens, $i - 1, $first, TRUE),
      ];
    }
    return $arguments;
  }

  /**
   * Finds the argument passed for a parameter.
   *
   * @param list<array{name: string|null, start: int, end: int}> $arguments
   *   The arguments of the call, from getArguments().
   * @param int $position
   *   The zero-based position of the parameter.
   * @param string $name
   *   The name of the parameter.
   *
   * @return array{0: int, 1: int}|null
   *   The positions of the first and last token of the value, or NULL when the
   *   call does not pass the parameter.
   */
  protected function findArgument(array $arguments, int $position, string $name): ?array {
    foreach ($arguments as $index => $argument) {
      if ($argument['name'] === $name || ($argument['name'] === NULL && $index === $position)) {
        return [$argument['start'], $argument['end']];
      }
    }
    return NULL;
  }

  /**
   * Checks whether an argument is an empty array literal.
   *
   * @param \PHP_CodeSniffer\Files\File $phpcsFile
   *   The file being scanned.
   * @param array{0: int, 1: int} $argument
   *   The positions of the first and last token of the value.
   *
   * @return bool
   *   TRUE for [] and array().
   */
  protected function isEmptyArray(File $phpcsFile, array $argument): bool {
    $tokens = $phpcsFile->getTokens();
    [$first, $last] = $argument;
    $opener = match ($tokens[$first]['code']) {
      T_OPEN_SHORT_ARRAY => $first,
      T_ARRAY => $tokens[$first]['parenthesis_opener'] ?? NULL,
      default => NULL,
    };
    if ($opener === NULL) {
      return FALSE;
    }
    $closer = $tokens[$first]['code'] === T_ARRAY ? $tokens[$first]['parenthesis_closer'] : $tokens[$first]['bracket_closer'];
    return $closer === $last && $phpcsFile->findNext(Tokens::$emptyTokens, $opener + 1, $closer, TRUE) === FALSE;
  }

}
