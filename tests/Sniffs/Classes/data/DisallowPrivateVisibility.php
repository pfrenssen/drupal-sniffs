<?php

class Example {

  public const A = 1;

  protected const B = 2;

  private const C = 3;

  public int $a = 1;

  protected int $b = 2;

  private int $c = 3;

  public function __construct(
    protected int $promoted,
    private int $privatePromoted,
    private readonly int $privateReadonly,
  ) {}

  protected function a(): void {}

  private function b(): void {}

  private static function c(): void {}

  // A private comment and a 'private' string are not visibility.
  public function d(): string {
    return 'private';
  }

}

trait ExampleTrait {

  private function e(): void {}

}

class ExampleTraitUser {

  use ExampleTrait {
    e as private f;
  }

}

enum ExampleEnum {

  case A;

  private const D = 4;

  private function g(): void {}

}
