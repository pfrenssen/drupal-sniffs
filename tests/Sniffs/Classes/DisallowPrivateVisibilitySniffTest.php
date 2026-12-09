<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs\Classes;

use PFrenssenDrupalSniffs\Tests\Sniffs\SniffTestCase;

/**
 * Tests the DisallowPrivateVisibility sniff.
 */
class DisallowPrivateVisibilitySniffTest extends SniffTestCase {

  /**
   * Tests that every private member is reported.
   */
  public function testErrors(): void {
    $file = $this->checkFile('DisallowPrivateVisibility.php');
    $this->assertErrors([
      9 => 'PrivateForbidden',
      15 => 'PrivateForbidden',
      19 => 'PrivateForbidden',
      20 => 'PrivateForbidden',
      25 => 'PrivateForbidden',
      27 => 'PrivateForbidden',
      38 => 'PrivateForbidden',
      45 => 'PrivateForbidden',
      54 => 'PrivateForbidden',
      56 => 'PrivateForbidden',
    ], $file);
  }

  /**
   * Tests that the fixer replaces private with protected.
   */
  public function testFixes(): void {
    $this->assertFixed($this->checkFile('DisallowPrivateVisibility.php'));
  }

}
