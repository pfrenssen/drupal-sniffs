<?php

/**
 * Wraps too early.
 *
 * This paragraph wraps well before the line limit, so
 * the next word fits on the line above it.
 *
 * This paragraph is filled to the line limit and leaves no room for the next
 * word on the line above.
 *
 * A line that ends with a colon introduces a list:
 * - First item.
 * - Second item.
 *
 * @code
 * $short = 1;
 * $code = 2;
 * @endcode
 *
 * @param int $a
 *   A parameter description that wraps
 *   too early as well.
 *
 * @return int
 *   The value.
 */
function example_fill(int $a): int {
  return $a;
}

/**
 * @Annotation(
 *   id = "example",
 *   label = "Example"
 * )
 */
function example_annotation(): void {
}
