<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs\Drupal;

use PFrenssenDrupalSniffs\Tests\Sniffs\SniffTestCase;

/**
 * Tests the DrupalServiceFacade sniff.
 */
class DrupalServiceFacadeSniffTest extends SniffTestCase {

  /**
   * Tests chained calls and undocumented assignments.
   */
  public function testErrors(): void {
    $file = $this->checkFile('DrupalServiceFacade.php');
    $this->assertErrors([
      4 => 'ChainedMethodCall',
      5 => 'ChainedMethodCall',
      15 => 'MissingVarAnnotation',
      19 => 'InvalidVarAnnotation',
      24 => 'InvalidVarAnnotation',
    ], $file);
  }

}
