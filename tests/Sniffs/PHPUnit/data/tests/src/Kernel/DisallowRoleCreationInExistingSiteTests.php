<?php

class ExampleKernelTest extends KernelTestBase {

  public function testRoles(): void {
    $this->createRole(['access content']);
    $this->createUser(['access content']);
  }

}
