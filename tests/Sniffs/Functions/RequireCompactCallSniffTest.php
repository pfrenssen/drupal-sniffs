<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs\Functions;

use PFrenssenDrupalSniffs\Tests\Sniffs\SniffTestCase;

/**
 * Tests the RequireCompactCall sniff.
 */
class RequireCompactCallSniffTest extends SniffTestCase {

  /**
   * Tests the reported calls.
   */
  public function testErrors(): void {
    $file = $this->checkFile('RequireCompactCall.php');
    $this->assertErrors([
      6 => 'RequiredCompactCall',
      10 => 'RequiredCompactCall',
      13 => 'RequiredCompactCall',
    ], $file);
  }

  /**
   * Tests the fixes.
   */
  public function testFixes(): void {
    $this->assertFixed($this->checkFile('RequireCompactCall.php'));
  }

  /**
   * Tests that a lower line length leaves longer calls alone.
   */
  public function testMaxLineLength(): void {
    $file = $this->checkFile('RequireCompactCall.php', ['maxLineLength' => 30]);
    $this->assertErrors([13 => 'RequiredCompactCall'], $file);
  }

}
