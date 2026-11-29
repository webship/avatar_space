<?php

declare(strict_types=1);

namespace Drupal\Tests\avatar_space\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * People a space keeps private: staff and the person themselves see them.
 */
#[Group('avatar_space')]
#[RunTestsInSeparateProcesses]
final class PrivatePeopleTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'avatar_space',
    'field',
    'filter',
    'node',
    'system',
    'text',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('node', ['node_access']);
    $this->installSchema('user', ['users_data']);
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installConfig(['avatar_space', 'filter', 'node', 'user']);
    foreach (['student' => 'Student', 'staff_member' => 'Staff member'] as $type => $name) {
      NodeType::create(['type' => $type, 'name' => $name])->save();
    }
    FieldStorageConfig::create([
      'field_name' => 'field_account',
      'entity_type' => 'node',
      'type' => 'entity_reference',
      'settings' => ['target_type' => 'user'],
    ])->save();
    FieldConfig::create(['field_name' => 'field_account', 'entity_type' => 'node', 'bundle' => 'student'])->save();
    // User 1 would bypass node access: take that id first.
    $this->createUser();
    $this->config('avatar_space.settings')->set('private_people', ['student'])->save();
  }

  /**
   * Students are private; staff profiles stay open to everyone signed in.
   */
  public function testPrivatePeople(): void {
    $teacher = $this->createUser(['access content', 'view private people']);
    $sami = $this->createUser(['access content']);
    $lina = $this->createUser(['access content']);
    $parent = $this->createUser(['access content']);

    $student = static fn (string $name, $account) => Node::create([
      'type' => 'student',
      'title' => $name,
      'uid' => $teacher->id(),
      'field_account' => $account->id(),
    ]);
    $sami_profile = $student('Sami', $sami);
    $sami_profile->save();
    $student('Lina', $lina)->save();
    $head = Node::create(['type' => 'staff_member', 'title' => 'Mrs Huda', 'uid' => $teacher->id()]);
    $head->save();

    // Pages.
    $this->assertTrue($sami_profile->access('view', $teacher));
    $this->assertTrue($sami_profile->access('view', $sami));
    $this->assertFalse($sami_profile->access('view', $lina));
    $this->assertFalse($sami_profile->access('view', $parent));
    $this->assertTrue($head->access('view', $parent));

    // Lists, and so what an avatar tells: they go through the same grants.
    $listed = fn ($account) => $this->listedFor($account);
    $this->assertSame(['Lina', 'Mrs Huda', 'Sami'], $listed($teacher));
    $this->assertSame(['Mrs Huda', 'Sami'], $listed($sami));
    $this->assertSame(['Mrs Huda'], $listed($parent));
  }

  /**
   * The grants behind it: who gets which, and what a profile is given.
   */
  public function testGrants(): void {
    $teacher = $this->createUser(['access content', 'view private people']);
    $sami = $this->createUser(['access content']);
    $hooks = \Drupal::moduleHandler();
    $grant = ['grant_view' => 1, 'grant_update' => 0, 'grant_delete' => 0, 'langcode' => 'en'];

    // A published student: staff, the student and the author.
    $profile = Node::create([
      'type' => 'student',
      'title' => 'Sami',
      'uid' => $teacher->id(),
      'field_account' => $sami->id(),
    ]);
    $profile->save();
    $this->assertSame([
      ['realm' => 'avatar_space_private', 'gid' => 1] + $grant,
      ['realm' => 'avatar_space_own', 'gid' => (int) $sami->id()] + $grant,
      ['realm' => 'avatar_space_author', 'gid' => (int) $teacher->id()] + $grant,
    ], $hooks->invokeAll('node_access_records', [$profile]));

    // Unpublished: the author only, nobody sees a draft through the space.
    $profile->setUnpublished()->save();
    $this->assertSame([
      ['realm' => 'avatar_space_author', 'gid' => (int) $teacher->id()] + $grant,
    ], $hooks->invokeAll('node_access_records', [$profile]));
    $this->assertFalse($profile->access('view', $sami));

    // A student no account is linked to: staff and the author.
    $lina = Node::create(['type' => 'student', 'title' => 'Lina', 'uid' => $teacher->id()]);
    $lina->save();
    $this->assertSame(['avatar_space_private', 'avatar_space_author'], array_column($hooks->invokeAll('node_access_records', [$lina]), 'realm'));

    // A content type that is not private keeps Drupal's own access.
    $head = Node::create(['type' => 'staff_member', 'title' => 'Mrs Huda', 'uid' => $teacher->id()]);
    $head->save();
    $this->assertSame([], $hooks->invokeAll('node_access_records', [$head]));

    // Nobody is granted an edit or a delete by the space.
    $this->assertSame([
      'avatar_space_own' => [(int) $teacher->id()],
      'avatar_space_author' => [(int) $teacher->id()],
      'avatar_space_private' => [1],
    ], $hooks->invokeAll('node_grants', [$teacher, 'view']));
    $this->assertSame([
      'avatar_space_own' => [(int) $sami->id()],
      'avatar_space_author' => [(int) $sami->id()],
    ], $hooks->invokeAll('node_grants', [$sami, 'view']));
  }

  /**
   * Without the field that links a person to an account, staff only.
   */
  public function testNoAccountField(): void {
    $this->config('avatar_space.settings')->set('account_field', '')->save();
    $teacher = $this->createUser(['access content', 'view private people']);
    $sami = $this->createUser(['access content']);
    $profile = Node::create([
      'type' => 'student',
      'title' => 'Sami',
      'uid' => $teacher->id(),
      'field_account' => $sami->id(),
    ]);
    $profile->save();

    $this->assertTrue($profile->access('view', $teacher));
    $this->assertFalse($profile->access('view', $sami));
  }

  /**
   * A content type made private later is private once its people are saved.
   */
  public function testMadePrivateLater(): void {
    $teacher = $this->createUser(['access content', 'view private people']);
    $parent = $this->createUser(['access content']);
    $head = Node::create(['type' => 'staff_member', 'title' => 'Mrs Huda', 'uid' => $teacher->id()]);
    $head->save();
    $this->assertTrue($head->access('view', $parent));

    $this->config('avatar_space.settings')->set('private_people', ['student', 'staff_member'])->save();
    $head->save();
    \Drupal::entityTypeManager()->getAccessControlHandler('node')->resetCache();
    $this->assertFalse($head->access('view', $parent));
    $this->assertTrue($head->access('view', $teacher));
  }

  /**
   * Lists the node titles an account sees in an access-checked query.
   */
  private function listedFor($account): array {
    $this->setCurrentUser($account);
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $ids = $storage->getQuery()->accessCheck(TRUE)->sort('title')->execute();
    return array_values(array_map(static fn ($node) => $node->label(), $storage->loadMultiple($ids)));
  }

}
