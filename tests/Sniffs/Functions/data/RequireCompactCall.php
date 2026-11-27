<?php

class Example {

  public function example(): void {
    $this->doSomething(
      $a,
      $b,
    );
    $result = example_function(
      ['key' => 'value'],
    );
    $object = new Example(
      $a,
    );

    // Too long for a single line.
    $this->doSomething(
      $aVeryLongArgumentNameNumberOne, $aVeryLongArgumentNameNumberTwo,
      $aVeryLongArgumentNameNumberThree,
    );

    // Comments, closures, multiline strings and multiline nested calls.
    $this->doSomething(
      // A comment.
      $a,
    );
    array_map(
      fn ($x) => $x,
      $a,
    );
    $this->doSomething('first
      second');
    $this->doSomething($a, $this->other(
      $b,
    ));

    // A single-line call is fine.
    $this->doSomething($a, $b);
  }

  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity_type.manager'),
    );
  }

}
