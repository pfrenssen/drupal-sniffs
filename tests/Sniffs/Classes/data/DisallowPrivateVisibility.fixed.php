<?php

class Example {

  public const A = 1;

  protected const B = 2;

  protected const C = 3;

  public int $a = 1;

  protected int $b = 2;

  protected int $c = 3;

  public function __construct(
    protected int $promoted,
    protected int $privatePromoted,
    protected readonly int $privateReadonly,
  ) {}

  protected function a(): void {}

  protected function b(): void {}

  protected static function c(): void {}

  // A private comment and a 'private' string are not visibility.
  public function d(): string {
    return 'private';
  }

}

trait ExampleTrait {

  protected function e(): void {}

}

class ExampleTraitUser {

  use ExampleTrait {
    e as protected f;
  }

}

enum ExampleEnum {

  case A;

  private const D = 4;

  private function g(): void {}

}

final class FinalExample {

  private const E = 5;

  private int $h = 6;

  public function __construct(
    private int $finalPromoted,
  ) {}

  private function i(): void {}

  // An anonymous class can be extended through class_alias().
  public function j(): object {
    return new class {

      protected function k(): void {}

    };
  }

}

final class FinalTraitUser {

  use ExampleTrait {
    e as private l;
  }

}

final readonly class FinalReadonlyExample {

  private int $m;

}

readonly final class ReadonlyFinalExample {

  private int $n;

}

readonly class ReadonlyExample {

  protected int $o;

}

abstract class AbstractExample {

  protected function p(): void {}

}
