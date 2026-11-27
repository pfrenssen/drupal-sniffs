<?php

function example(): void {
  // This comment wraps well before the line limit, so
  // the next word fits on the line above it.
  $a = 1;

  // This comment is filled to the line limit and leaves no room for the next
  // word on the line above.
  $b = 2;

  // A separate comment.

  // Another separate comment that is not joined with the one above it.
  $c = 3; // A trailing comment that
  // is not part of a run.

  // A line that ends with a colon introduces a list:
  // - First item.
  // - Second item.
  $d = 4;
}
