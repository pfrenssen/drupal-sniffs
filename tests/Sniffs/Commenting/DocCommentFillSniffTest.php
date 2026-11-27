<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs\Commenting;

use PFrenssenDrupalSniffs\Tests\Sniffs\SniffTestCase;

/**
 * Tests the DocCommentFill sniff.
 */
class DocCommentFillSniffTest extends SniffTestCase {

  /**
   * Tests the reported lines.
   */
  public function testErrors(): void {
    $file = $this->checkFile('DocCommentFill.php');
    $this->assertErrors([6 => 'Underfilled', 22 => 'Underfilled'], $file);
  }

  /**
   * Tests the fixes.
   */
  public function testFixes(): void {
    $this->assertFixed($this->checkFile('DocCommentFill.php'));
  }

  /**
   * Tests that a higher line limit reports more lines.
   */
  public function testLineLimit(): void {
    $file = $this->checkFile('DocCommentFill.php', ['lineLimit' => 120]);
    $this->assertErrors([6 => 'Underfilled', 9 => 'Underfilled', 22 => 'Underfilled'], $file);
  }

}
