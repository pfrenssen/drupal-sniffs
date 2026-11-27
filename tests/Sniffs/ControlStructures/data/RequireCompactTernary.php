<?php

$a = $condition
  ? 'yes'
  : 'no';
$b = [
  'key' => $condition
    ? $this->one()
    : $this->two(),
];
example_function($condition
  ? 1
  : 2);

// Too long for a single line.
$c = $aVeryLongConditionVariableName && $anotherVeryLongConditionVariableName
  ? $aVeryLongValueVariableNameNumberOne
  : $aVeryLongValueVariableNameNumberTwo;

// Short and nested ternaries, comments and closures are left alone.
$d = $value
  ?: 'default';
$e = $one
  ? ($two ? 1 : 2)
  : 3;
$f = $condition
  // A comment.
  ? 1
  : 2;
$g = $condition
  ? fn () => 1
  : NULL;

// A single-line ternary is fine.
$h = $condition ? 1 : 2;
