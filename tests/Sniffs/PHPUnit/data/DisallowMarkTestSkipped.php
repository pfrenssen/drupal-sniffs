<?php

class ExampleTest extends TestCase {

  public function testSkipped(): void {
    $this->markTestSkipped('Not ready.');
  }

  public function testStaticSkipped(): void {
    static::markTestSkipped('Not ready.');
  }

  public function testIncomplete(): void {
    $this->markTestIncomplete('Not ready.');
  }

  public function testMention(): void {
    // A comment that mentions markTestSkipped is fine.
    $name = 'markTestSkipped';
    $this->assertSame($name, $this->markTestSkipped);
  }

}
