<?php

class ExampleJavascriptTest extends ExistingSiteSelenium2DriverTestBase {

  public function testRoles(): void {
    $this->createUser(['access content']);
  }

}
