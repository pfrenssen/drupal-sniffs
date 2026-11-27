<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs\Commenting;

use PFrenssenDrupalSniffs\Tests\Sniffs\SniffTestCase;

/**
 * Tests the RequireFunctionDocTags sniff.
 */
class RequireFunctionDocTagsSniffTest extends SniffTestCase {

  /**
   * Tests missing @param and @return tags, and the exemptions.
   */
  public function testErrors(): void {
    $file = $this->checkFile('RequireFunctionDocTags.php');
    $this->assertErrors([6 => ['MissingParam', 'MissingReturn'], 74 => ['MissingParam', 'MissingReturn']], $file);
  }

}
