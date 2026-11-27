<?php

function example_chained(): void {
  \Drupal::service('entity_type.manager')->getStorage('node');
  Drupal::service('cache.default')->get('key');
}

function example_documented(): void {
  /** @var \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager */
  $entity_type_manager = \Drupal::service('entity_type.manager');
  $entity_type_manager->getStorage('node');
}

function example_undocumented(): void {
  $entity_type_manager = \Drupal::service('entity_type.manager');
}

function example_without_variable(): void {
  /** @var \Drupal\Core\Entity\EntityTypeManagerInterface */
  $entity_type_manager = \Drupal::service('entity_type.manager');
}

function example_wrong_variable(): void {
  /** @var \Drupal\Core\Entity\EntityTypeManagerInterface $manager */
  $entity_type_manager = \Drupal::service('entity_type.manager');
}

function example_allowed(): void {
  // Other facade methods, properties and expressions are not affected.
  $time = \Drupal::time()->getRequestTime();
  $this->entityTypeManager = \Drupal::service('entity_type.manager');
  $exists = \Drupal::service('module_handler') !== NULL;
  return \Drupal::service('renderer');
}
