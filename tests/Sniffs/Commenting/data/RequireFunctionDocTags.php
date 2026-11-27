<?php

/**
 * Has a parameter and a return value, but no tags.
 */
function example_untagged(int $a): int {
  return $a;
}

/**
 * Has tags for both.
 *
 * @param int $a
 *   A number.
 *
 * @return int
 *   The number.
 */
function example_tagged(int $a): int {
  return $a;
}

/**
 * Returns nothing, so needs no return tag.
 *
 * @param int $a
 *   A number.
 */
function example_void(int $a): void {
}

/**
 * Has no return type declaration, so needs no return tag.
 */
function example_no_return_type() {
}

/**
 * Implements hook_help().
 */
function example_help(string $route_name): string {
  return '';
}

function example_without_doc_comment(int $a): int {
  return $a;
}

class ExampleTest {

  /**
   * Constructs an example.
   */
  public function __construct(int $a) {
  }

  /**
   * {@inheritdoc}
   */
  public function inherited(int $a): int {
    return $a;
  }

  /**
   * Tests something.
   */
  public function testSomething(int $a): void {
  }

  /**
   * Is not a test method.
   */
  #[\Override]
  public function helper(int $a): bool {
    return TRUE;
  }

}
