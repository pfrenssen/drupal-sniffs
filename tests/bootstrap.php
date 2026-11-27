<?php

/**
 * @file
 * Loads PHP_CodeSniffer, which has no Composer autoloader, for the tests.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../vendor/squizlabs/php_codesniffer/autoload.php';
require_once __DIR__ . '/../vendor/squizlabs/php_codesniffer/src/Util/Tokens.php';

if (!defined('PHP_CODESNIFFER_VERBOSITY')) {
  define('PHP_CODESNIFFER_VERBOSITY', 0);
}
if (!defined('PHP_CODESNIFFER_CBF')) {
  define('PHP_CODESNIFFER_CBF', FALSE);
}
if (!defined('PHP_CODESNIFFER_IN_TESTS')) {
  define('PHP_CODESNIFFER_IN_TESTS', TRUE);
}
