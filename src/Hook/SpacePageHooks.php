<?php

declare(strict_types=1);

namespace Drupal\avatar_space\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Theme\ThemeManagerInterface;

/**
 * The pages of a space drawn with Gin.
 */
final class SpacePageHooks {

  /**
   * Constructs the hooks.
   */
  public function __construct(
    private readonly ThemeManagerInterface $themeManager,
  ) {}

  /**
   * Implements hook_page_attachments().
   *
   * The spaces draw their pages with Default Admin (or Gin): their main menu
   * shows as tabs.
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    if (in_array($this->themeManager->getActiveTheme()->getName(), ['default_admin', 'gin'], TRUE)) {
      $attachments['#attached']['library'][] = 'avatar_space/space';
    }
  }

}
