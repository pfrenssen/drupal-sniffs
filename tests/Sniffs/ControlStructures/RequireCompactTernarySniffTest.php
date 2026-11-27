<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs\ControlStructures;

use PFrenssenDrupalSniffs\Tests\Sniffs\SniffTestCase;

/**
 * Tests the RequireCompactTernary sniff.
 */
class RequireCompactTernarySniffTest extends SniffTestCase {

  /**
   * Tests the reported ternaries.
   */
  public function testErrors(): void {
    $file = $this->checkFile('RequireCompactTernary.php');
    $this->assertErrors([
      4 => 'RequiredCompactTernary',
      8 => 'RequiredCompactTernary',
      12 => 'RequiredCompactTernary',
    ], $file);
  }

  /**
   * Tests the fixes.
   */
  public function testFixes(): void {
    $this->assertFixed($this->checkFile('RequireCompactTernary.php'));
  }

  /**
   * Tests that a lower line length leaves longer ternaries alone.
   */
  public function testMaxLineLength(): void {
    $file = $this->checkFile('RequireCompactTernary.php', ['maxLineLength' => 40]);
    $this->assertErrors([4 => 'RequiredCompactTernary', 12 => 'RequiredCompactTernary'], $file);
  }

}
