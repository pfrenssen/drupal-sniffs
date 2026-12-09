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

  protected const D = 4;

  protected function g(): void {}

}
