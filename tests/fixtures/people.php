<?php

/**
 * @file
 * The people and menu links of the Avatar Space acceptance suite.
 *
 * Run it with Drush once tests/recipes/avatar_space_test is applied and the
 * accounts are there (tests/README.md):
 * @code
 * drush php:script modules/contrib/avatar_space/tests/fixtures/people.php
 * @endcode
 * It can run again: what is there is saved again, never made twice. With
 * "clean" it removes what it made:
 * @code
 * drush php:script modules/contrib/avatar_space/tests/fixtures/people.php clean
 * @endcode
 */

declare(strict_types=1);

use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;

$clean = in_array('clean', $extra ?? [], TRUE);
$entity_type_manager = \Drupal::entityTypeManager();
$nodes = $entity_type_manager->getStorage('node');
$links = $entity_type_manager->getStorage('menu_link_content');

// The student's own account, by the name the suite logs in with.
$student_name = getenv('SPACE_STUDENT_USER') ?: 'space_student';
$student = current($entity_type_manager->getStorage('user')->loadByProperties(['name' => $student_name]));
if (!$student && !$clean) {
  throw new \RuntimeException(sprintf('The account "%s" is not there: create the accounts of the suite first.', $student_name));
}

// Sami is linked to that account; Lina to none; the teacher is not private.
$people = [
  'Sami Student' => ['space_test_student', '/space-test/sami', $student ? $student->id() : NULL],
  'Lina Student' => ['space_test_student', '/space-test/lina', NULL],
  'Huda Teacher' => ['space_test_teacher', '/space-test/huda', NULL],
];
foreach ($people as $title => [$type, $alias, $account]) {
  $node = current($nodes->loadByProperties(['type' => $type, 'title' => $title]));
  if ($clean) {
    if ($node) {
      $node->delete();
    }
    continue;
  }
  $node = $node ?: Node::create(['type' => $type, 'title' => $title, 'uid' => 1]);
  $node->setPublished();
  // A site with an editorial workflow on these types: a draft is not a
  // published page.
  if (\Drupal::hasService('content_moderation.moderation_information') && \Drupal::service('content_moderation.moderation_information')->isModeratedEntity($node)) {
    $node->set('moderation_state', 'published');
  }
  // Pathauto, where it is installed, leaves this alias as it is.
  $node->set('path', ['alias' => $alias] + (\Drupal::moduleHandler()->moduleExists('pathauto') ? ['pathauto' => 0] : []));
  if ($node->hasField('field_account')) {
    $node->set('field_account', $account);
  }
  $node->save();
}

// Two tabs of the main menu, on pages Default Admin draws: one for each state
// of a tab.
$tabs = [
  'Space test content' => 'internal:/admin/content',
  'Space test people' => 'internal:/admin/people',
];
$weight = 40;
foreach ($tabs as $title => $uri) {
  $link = current($links->loadByProperties(['menu_name' => 'main', 'title' => $title]));
  if ($clean) {
    if ($link) {
      $link->delete();
    }
    continue;
  }
  if (!$link) {
    MenuLinkContent::create([
      'title' => $title,
      'link' => ['uri' => $uri],
      'menu_name' => 'main',
      'weight' => $weight++,
    ])->save();
  }
}

print $clean ? "The fixtures of the Avatar Space suite are removed.\n" : "The fixtures of the Avatar Space suite are ready.\n";
