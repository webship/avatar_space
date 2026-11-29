<?php

declare(strict_types=1);

namespace Drupal\Tests\avatar_space\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\NodeAccessRebuild;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * A space's setup: the toolbar at the top in place of the Navigation sidebar.
 */
#[Group('avatar_space')]
#[RunTestsInSeparateProcesses]
final class SpaceSetupTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['avatar_space', 'system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    $this->installConfig(['avatar_space', 'system', 'user']);
    $this->container->get('module_installer')->install(['navigation']);
  }

  /**
   * Tells whether a module is installed now.
   */
  private function has(string $module): bool {
    return \Drupal::moduleHandler()->moduleExists($module);
  }

  /**
   * Turns the "top_toolbar" setting on or off.
   */
  private function setTopToolbar(bool $on): void {
    \Drupal::configFactory()->getEditable('avatar_space.settings')->set('top_toolbar', $on)->save();
  }

  /**
   * Runs the module's cron hook, as cron does.
   */
  private function cron(): void {
    \Drupal::moduleHandler()->invoke('avatar_space', 'cron');
  }

  /**
   * Cron applies a change of the setting, once.
   */
  public function testTopToolbarOnCron(): void {
    // Off, as a new site: Navigation stays.
    $this->cron();
    $this->assertTrue($this->has('navigation'));
    $this->assertFalse($this->has('toolbar'));

    // On: Navigation gives way to the toolbar.
    $this->setTopToolbar(TRUE);
    $this->cron();
    $this->assertFalse($this->has('navigation'));
    $this->assertTrue($this->has('toolbar'));

    // A site builder who installs Navigation again keeps it.
    \Drupal::service('module_installer')->install(['navigation']);
    $this->cron();
    $this->assertTrue($this->has('navigation'));

    // Off: Navigation is back when it was away.
    \Drupal::service('module_installer')->uninstall(['navigation']);
    $this->setTopToolbar(FALSE);
    $this->cron();
    $this->assertTrue($this->has('navigation'));
  }

  /**
   * A new space opens with its toolbar when the Drupal CMS installer is gone.
   */
  public function testTopToolbarAfterTheInstaller(): void {
    $this->setTopToolbar(TRUE);

    \Drupal::service('module_installer')->install(['node']);

    // Another module uninstalled changes nothing.
    \Drupal::moduleHandler()->invokeAll('modules_uninstalled', [['help'], FALSE]);
    $this->assertTrue($this->has('navigation'));

    \Drupal::service(NodeAccessRebuild::class)->setNeedsRebuild();
    \Drupal::moduleHandler()->invokeAll('modules_uninstalled', [['drupal_cms_installer'], FALSE]);
    $this->assertFalse($this->has('navigation'));
    $this->assertTrue($this->has('toolbar'));
    // The content permissions are built: nobody is asked to rebuild them.
    $this->assertFalse(\Drupal::service(NodeAccessRebuild::class)->needsRebuild());
  }

  /**
   * A site without content has no content permissions to build.
   */
  public function testAfterTheInstallerWithoutContent(): void {
    $this->assertFalse($this->has('node'));
    $this->setTopToolbar(TRUE);

    \Drupal::moduleHandler()->invokeAll('modules_uninstalled', [['drupal_cms_installer'], FALSE]);
    $this->assertFalse($this->has('navigation'));
    $this->assertTrue($this->has('toolbar'));
  }

}
