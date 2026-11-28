<?php

declare(strict_types=1);

namespace Drupal\avatar_space\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Extension\ModuleInstallerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\State\StateInterface;
use Drupal\Core\Theme\ThemeManagerInterface;

/**
 * Hook implementations for Avatar Space.
 */
final class AvatarSpaceHooks {

  /**
   * The state key holding the admin bar the space has now.
   */
  private const STATE_KEY = 'avatar_space.top_toolbar';

  /**
   * Constructs the hooks.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ModuleInstallerInterface $moduleInstaller,
    private readonly StateInterface $state,
    private readonly ThemeManagerInterface $themeManager,
  ) {}

  /**
   * Implements hook_page_attachments().
   *
   * The spaces draw their pages with Gin: their main menu shows as tabs.
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    if ($this->themeManager->getActiveTheme()->getName() === 'gin') {
      $attachments['#attached']['library'][] = 'avatar_space/space';
    }
  }

  /**
   * Implements hook_modules_uninstalled().
   *
   * The Drupal CMS installer uninstalls itself as its last step. The site is
   * complete then, and modules can be swapped, which a recipe cannot do while
   * it installs a site: so a new space opens with its top toolbar.
   */
  #[Hook('modules_uninstalled')]
  public function modulesUninstalled(array $modules): void {
    if (in_array('drupal_cms_installer', $modules, TRUE)) {
      $this->applyTopToolbar();
    }
  }

  /**
   * Implements hook_cron().
   *
   * Applies a change of the "top_toolbar" setting, and the setting itself on
   * a site that got it some other way than through the Drupal CMS installer.
   */
  #[Hook('cron')]
  public function cron(): void {
    $this->applyTopToolbar();
  }

  /**
   * Gives the site the admin bar its "top_toolbar" setting asks for.
   *
   * Gin shows its toolbar at the top of the page only without the Navigation
   * module, so with the setting on, Navigation gives way to the toolbar and
   * the left of the page stays free for the avatar's chat. It runs once per
   * change of the setting: a site builder who installs Navigation again keeps
   * it, and turning the setting off brings Navigation back.
   */
  private function applyTopToolbar(): void {
    $wanted = (bool) $this->configFactory->get('avatar_space.settings')->get('top_toolbar');
    if ($wanted === (bool) $this->state->get(self::STATE_KEY, FALSE)) {
      return;
    }
    if ($wanted) {
      if (!$this->moduleHandler->moduleExists('toolbar')) {
        $this->moduleInstaller->install(['toolbar']);
      }
      if ($this->moduleHandler->moduleExists('navigation')) {
        // Modules that need Navigation, such as Navigation Extra Tools, go
        // with it.
        $this->moduleInstaller->uninstall(['navigation']);
      }
    }
    elseif (!$this->moduleHandler->moduleExists('navigation')) {
      $this->moduleInstaller->install(['navigation']);
    }
    $this->state->set(self::STATE_KEY, $wanted);
  }

}
