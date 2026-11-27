<?php

use Drupal\user\Entity\Role;

class ExampleTest extends ExistingSiteBase {

  public function testRoles(): void {
    $this->createRole(['access content']);
    $this->createAdminRole();
    $this->grantPermissions($role, ['access content']);
    Role::create(['id' => 'example']);
    \Drupal\user\Entity\Role::create(['id' => 'example']);
    static::createRole(['access content']);
    $this?->createRole(['access content']);
  }

  public function testCreateUser(): void {
    $this->createUser(['access content']);
    $this->createUser($permissions);
    $this->createUser(array('access content'));
    $this->createUser([], NULL, TRUE);
    $this->createUser(['access content'], NULL, $admin);
    $this->createUser(permissions: ['access content']);
    $this->createUser(admin: TRUE);
    $this->createUser(values: ['roles' => ['editor']], permissions: ['access content']);
    $this->setUpCurrentUser([], ['access content']);
    $this->setUpCurrentUser([], [], TRUE);
    $this->setUpCurrentUser(permissions: ['access content']);
  }

  public function testCorrect(): void {
    $this->createUser();
    $this->createUser([]);
    $this->createUser(array());
    $this->createUser([ ]);
    $this->createUser([], NULL, FALSE, ['roles' => ['editor']]);
    $this->createUser([], 'name', NULL, ['roles' => [$this->createRoleName()]]);
    $this->createUser(values: ['roles' => ['editor'], 'admin' => TRUE]);
    $this->createUser(permissions: [], admin: FALSE);
    $this->createUser([], fn ($a, $b) => [$a, $b], FALSE,);
    $this->setUpCurrentUser(['roles' => ['editor']]);
    $this->setUpCurrentUser(['roles' => ['editor']], []);
    $node = Node::create(['type' => 'article']);
    $role = Role::load('editor');
    createRole(['access content']);
    // A comment that mentions $this->createRole() is fine.
    $name = 'createRole';
  }

}
