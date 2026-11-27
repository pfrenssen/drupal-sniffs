<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs\PHPUnit;

use PFrenssenDrupalSniffs\Tests\Sniffs\SniffTestCase;

/**
 * Tests the DisallowRoleCreationInExistingSiteTests sniff.
 */
class DisallowRoleCreationInExistingSiteTestsSniffTest extends SniffTestCase {

  /**
   * Tests that role creation in an ExistingSite test is reported.
   */
  public function testExistingSite(): void {
    $file = $this->checkFile('tests/src/ExistingSite/DisallowRoleCreationInExistingSiteTests.php');
    $this->assertErrors([
      8 => 'CreateRole',
      9 => 'CreateAdminRole',
      10 => 'GrantPermissions',
      11 => 'RoleCreate',
      12 => 'RoleCreate',
      13 => 'CreateRole',
      14 => 'CreateRole',
      18 => 'CreateUserWithPermissions',
      19 => 'CreateUserWithPermissions',
      20 => 'CreateUserWithPermissions',
      21 => 'CreateUserAsAdmin',
      22 => ['CreateUserWithPermissions', 'CreateUserAsAdmin'],
      23 => 'CreateUserWithPermissions',
      24 => 'CreateUserAsAdmin',
      25 => 'CreateUserWithPermissions',
      26 => 'SetUpCurrentUserWithPermissions',
      27 => 'SetUpCurrentUserAsAdmin',
      28 => 'SetUpCurrentUserWithPermissions',
    ], $file);
  }

  /**
   * Tests that an ExistingSiteJavascript test is checked as well.
   */
  public function testExistingSiteJavascript(): void {
    $file = $this->checkFile('tests/src/ExistingSiteJavascript/DisallowRoleCreationInExistingSiteTests.php');
    $this->assertErrors([6 => 'CreateUserWithPermissions'], $file);
  }

  /**
   * Tests that other tests are not checked.
   */
  public function testKernel(): void {
    $file = $this->checkFile('tests/src/Kernel/DisallowRoleCreationInExistingSiteTests.php');
    $this->assertErrors([], $file);
  }

}
