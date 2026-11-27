<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs\ControlStructures;

use PFrenssenDrupalSniffs\Tests\Sniffs\SniffTestCase;

/**
 * Tests the RequireEmptyForNullOrEmptyString sniff.
 */
class RequireEmptyForNullOrEmptyStringSniffTest extends SniffTestCase {

  /**
   * Tests the reported comparisons.
   */
  public function testErrors(): void {
    $file = $this->checkFile('RequireEmptyForNullOrEmptyString.php');
    $this->assertErrors([
      3 => 'NullOrEmptyStringComparison',
      5 => 'NullOrEmptyStringComparison',
      7 => 'NotNullAndNotEmptyStringComparison',
      9 => 'NotNullAndNotEmptyStringComparison',
      11 => 'NullOrEmptyStringComparison',
      15 => 'NullOrEmptyStringComparison',
    ], $file);
  }

  /**
   * Tests the fixes.
   */
  public function testFixes(): void {
    $this->assertFixed($this->checkFile('RequireEmptyForNullOrEmptyString.php'));
  }

}
