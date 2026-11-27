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
  ) {}

  protected function a(): void {}

  private function b(): void {}

  private static function c(): void {}

}
