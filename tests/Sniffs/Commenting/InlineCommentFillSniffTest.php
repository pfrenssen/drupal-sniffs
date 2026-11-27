<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs\Commenting;

use PFrenssenDrupalSniffs\Tests\Sniffs\SniffTestCase;

/**
 * Tests the InlineCommentFill sniff.
 */
class InlineCommentFillSniffTest extends SniffTestCase {

  /**
   * Tests the reported lines.
   */
  public function testErrors(): void {
    $file = $this->checkFile('InlineCommentFill.php');
    $this->assertErrors([4 => 'Underfilled'], $file);
  }

  /**
   * Tests the fixes.
   */
  public function testFixes(): void {
    $this->assertFixed($this->checkFile('InlineCommentFill.php'));
  }

}
