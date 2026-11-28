<?php

declare(strict_types=1);

namespace Drupal\avatar_space\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\node\NodeInterface;

/**
 * People a space keeps private, such as the students of a school.
 *
 * Drupal builds this class whenever content is saved or its access is
 * checked, the Drupal CMS installer included: it needs nothing but the
 * configuration.
 */
final class PrivatePeopleHooks {

  /**
   * Constructs the hooks.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Implements hook_node_access_records().
   *
   * People of a private content type (the students of a school) may be seen
   * by those with "View private people" and by the person themselves, through
   * the account their profile links to. Everything else keeps Drupal's own
   * access: no records here.
   */
  #[Hook('node_access_records')]
  public function nodeAccessRecords(NodeInterface $node): array {
    $settings = $this->configFactory->get('avatar_space.settings');
    if (!in_array($node->bundle(), $settings->get('private_people') ?? [], TRUE)) {
      return [];
    }
    $grant = [
      'grant_view' => 1,
      'grant_update' => 0,
      'grant_delete' => 0,
      'langcode' => $node->language()->getId(),
    ];
    // Unpublished people stay with Drupal's own rules for unpublished content.
    $records = [];
    if ($node->isPublished()) {
      $records[] = ['realm' => 'avatar_space_private', 'gid' => 1] + $grant;
      $field = (string) $settings->get('account_field');
      if ($field !== '' && $node->hasField($field)) {
        foreach ($node->get($field) as $item) {
          if ($item->target_id) {
            $records[] = ['realm' => 'avatar_space_own', 'gid' => (int) $item->target_id] + $grant;
          }
        }
      }
    }
    // Their authors (the staff who keep the profiles) edit them as before.
    $records[] = ['realm' => 'avatar_space_author', 'gid' => (int) $node->getOwnerId()] + $grant;
    return $records;
  }

  /**
   * Implements hook_node_grants().
   */
  #[Hook('node_grants')]
  public function nodeGrants(AccountInterface $account, string $operation): array {
    $grants = [
      'avatar_space_own' => [(int) $account->id()],
      'avatar_space_author' => [(int) $account->id()],
    ];
    if ($account->hasPermission('view private people')) {
      $grants['avatar_space_private'] = [1];
    }
    return $grants;
  }

}
