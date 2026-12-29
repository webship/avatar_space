<?php

declare(strict_types=1);

namespace Drupal\avatar_space\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Extension\ModuleInstallerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\State\StateInterface;
use Drupal\node\NodeAccessRebuild;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Finishes a space's setup: the toolbar at the top, the content permissions.
 *
 * Apart from the other hooks: the module installer it needs cannot be built in
 * the middle of an installer, only once it has finished.
 */
final class SpaceSetupHooks {

  /**
   * The state key holding the admin bar the space has now.
   */
  public const STATE_KEY = 'avatar_space.top_toolbar';

  /**
   * The installers that uninstall themselves as their last step.
   *
   * The Webship installer of the drupal/website project template does.
   * Drupal core's installer, which installs a site straight from a site
   * template, leaves nothing to uninstall: there the first cron run gives
   * the space its toolbar, and RecipeAppliedSubscriber builds the content
   * permissions.
   */
  public const INSTALLERS = ['webship'];

  /**
   * Constructs the hooks.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ModuleInstallerInterface $moduleInstaller,
    private readonly StateInterface $state,
    #[Autowire(service: 'extension.list.module')]
    private readonly ModuleExtensionList $moduleList,
    private readonly ?NodeAccessRebuild $nodeAccessRebuild = NULL,
  ) {}

  /**
   * Implements hook_modules_uninstalled().
   *
   * An installer that uninstalls itself does so as its last step. The site is
   * complete then, and modules can be swapped, which a recipe cannot do while
   * it installs a site: so a new space opens with its top toolbar, and with
   * its content permissions built.
   */
  #[Hook('modules_uninstalled')]
  public function modulesUninstalled(array $modules): void {
    if (array_intersect(self::INSTALLERS, $modules)) {
      // Avatar Space keeps some people private with node access grants: the
      // new site's content gets its grants now, so nobody is asked to
      // rebuild the content permissions on day one. Before the toolbar: the
      // swap of modules builds a new container, and this service is of the
      // one this object was built in. A site without the Node module has no
      // content permissions, and no such service.
      if ($this->nodeAccessRebuild?->needsRebuild()) {
        $this->nodeAccessRebuild->rebuild();
      }
      $this->applyTopToolbar();
    }
  }

  /**
   * Implements hook_cron().
   *
   * Applies a change of the "top_toolbar" setting, and the setting itself on
   * a site that got it some other way than through an installer that
   * uninstalls itself, such as Drupal core's installer.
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
   *
   * The Toolbar module is deprecated in Drupal 11.5 and gone from Drupal 12,
   * and Default Admin works with Navigation: where the Toolbar module is not
   * there, the setting changes nothing and Navigation stays.
   */
  private function applyTopToolbar(): void {
    $wanted = (bool) $this->configFactory->get('avatar_space.settings')->get('top_toolbar');
    if ($wanted === (bool) $this->state->get(self::STATE_KEY, FALSE)) {
      return;
    }
    if ($wanted && !$this->moduleList->exists('toolbar')) {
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
