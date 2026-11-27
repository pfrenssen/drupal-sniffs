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
      24 => 'PrivateForbidden',
      26 => 'PrivateForbidden',
    ], $file);
  }

}
