<?php

declare(strict_types=1);

namespace PFrenssenDrupalSniffs\Tests\Sniffs;

use PHPUnit\Framework\TestCase;
use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Files\LocalFile;
use PHP_CodeSniffer\Runner;
use PHP_CodeSniffer\Util\Common;

/**
 * Runs a single sniff on a fixture file and checks the result.
 *
 * The sniff under test is derived from the test class name:
 * PFrenssenDrupalSniffs\Tests\Sniffs\Foo\BarSniffTest tests
 * PFrenssenDrupalSniffs\Sniffs\Foo\BarSniff. Fixtures are in the "data"
 * directory next to the test; the fixed version of "x.php" is "x.fixed.php".
 */
abstract class SniffTestCase extends TestCase {

  /**
   * Runs the sniff under test on a fixture file.
   *
   * @param string $fixture
   *   The file name of the fixture, relative to the "data" directory.
   * @param array<string, mixed> $properties
   *   The sniff properties to set, keyed by property name.
   *
   * @return \PHP_CodeSniffer\Files\File
   *   The processed file.
   */
  protected function checkFile(string $fixture, array $properties = []): File {
    $runner = new Runner();
    // Without an explicit standard, PHP_CodeSniffer loads the phpcs.xml.dist of
    // the working directory, whose include and exclude patterns would apply to
    // the fixtures.
    $runner->config = new Config(['-s', '--standard=' . dirname(__DIR__, 2) . '/PFrenssenDrupalSniffs/ruleset.xml']);
    $runner->init();

    $sniffClass = $this->getSniffClass();
    $sniffCode = Common::getSniffCode($sniffClass);
    foreach ($properties as $name => $value) {
      $runner->ruleset->ruleset[$sniffCode]['properties'][$name] = ['scope' => 'sniff', 'value' => $value];
    }
    $runner->ruleset->sniffs = [$sniffClass => new $sniffClass()];
    $runner->ruleset->populateTokenListeners();

    $file = new LocalFile($this->getFixturePath($fixture), $runner->ruleset, $runner->config);
    $file->process();
    return $file;
  }

  /**
   * Asserts the errors of a processed file.
   *
   * @param array<int, string|list<string>> $expected
   *   The expected error codes, keyed by line number. Each value is an error
   *   code without the sniff prefix, or a list of them.
   * @param \PHP_CodeSniffer\Files\File $file
   *   The processed file.
   */
  protected function assertErrors(array $expected, File $file): void {
    $prefix = Common::getSniffCode($this->getSniffClass()) . '.';
    $actual = [];
    foreach ($file->getErrors() as $line => $columns) {
      foreach ($columns as $errors) {
        foreach ($errors as $error) {
          $actual[$line][] = str_replace($prefix, '', $error['source']);
        }
      }
    }
    $expected = array_map(static fn (string|array $codes): array => (array) $codes, $expected);
    ksort($expected);
    ksort($actual);
    $this->assertSame($expected, $actual);
    $this->assertSame(0, $file->getWarningCount(), 'The sniff reports no warnings.');
  }

  /**
   * Asserts that fixing a processed file results in its fixed fixture.
   *
   * @param \PHP_CodeSniffer\Files\File $file
   *   The processed file.
   */
  protected function assertFixed(File $file): void {
    $file->disableCaching();
    $this->assertTrue($file->fixer->fixFile(), 'The fixer converges.');
    $this->assertStringEqualsFile(preg_replace('/\.php$/', '.fixed.php', $file->getFilename()), $file->fixer->getContents());
  }

  /**
   * Returns the class name of the sniff under test.
   *
   * @return class-string<\PHP_CodeSniffer\Sniffs\Sniff>
   *   The sniff class name.
   */
  protected function getSniffClass(): string {
    return preg_replace(['/\\\\Tests\\\\/', '/Test$/'], ['\\', ''], static::class);
  }

  /**
   * Returns the absolute path of a fixture.
   *
   * @param string $fixture
   *   The file name of the fixture, relative to the "data" directory.
   *
   * @return string
   *   The path.
   */
  protected function getFixturePath(string $fixture): string {
    $directory = dirname((new \ReflectionClass(static::class))->getFileName());
    return $directory . '/data/' . $fixture;
  }

}
