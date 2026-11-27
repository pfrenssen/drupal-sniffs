<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs\PHPUnit;

use PFrenssenDrupalSniffs\Tests\Sniffs\SniffTestCase;

/**
 * Tests the DisallowMarkTestSkipped sniff.
 */
class DisallowMarkTestSkippedSniffTest extends SniffTestCase {

  /**
   * Tests that calls of markTestSkipped() are reported.
   */
  public function testErrors(): void {
    $file = $this->checkFile('DisallowMarkTestSkipped.php');
    $this->assertErrors([6 => 'Forbidden', 10 => 'Forbidden'], $file);
  }

}
