<?php

declare(strict_types=1);

namespace Drupal\Tests\avatar_space\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\NodeAccessRebuild;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests a space's setup.
 *
 * The toolbar at the top in place of the Navigation sidebar, where the
 * Toolbar module is there (it is gone from Drupal 12), and the content
 * permissions.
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
   * Whether this codebase has the Toolbar module (Drupal 11; not Drupal 12).
   */
  private function codebaseHasToolbar(): bool {
    return \Drupal::service('extension.list.module')->exists('toolbar');
  }

  /**
   * Skips a test of the toolbar swap where there is no Toolbar module.
   */
  private function needsToolbar(): void {
    if (!$this->codebaseHasToolbar()) {
      $this->markTestSkipped('This codebase has no Toolbar module.');
    }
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
    $this->needsToolbar();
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
   * A new space opens with its toolbar when the Webship installer is gone.
   */
  public function testTopToolbarAfterTheInstaller(): void {
    $this->needsToolbar();
    $this->setTopToolbar(TRUE);

    \Drupal::service('module_installer')->install(['node']);

    // Another module uninstalled changes nothing.
    \Drupal::moduleHandler()->invokeAll('modules_uninstalled', [['help'], FALSE]);
    $this->assertTrue($this->has('navigation'));

    \Drupal::service(NodeAccessRebuild::class)->setNeedsRebuild();
    \Drupal::moduleHandler()->invokeAll('modules_uninstalled', [['webship'], FALSE]);
    $this->assertFalse($this->has('navigation'));
    $this->assertTrue($this->has('toolbar'));
    // The content permissions are built: nobody is asked to rebuild them.
    $this->assertFalse(\Drupal::service(NodeAccessRebuild::class)->needsRebuild());
  }

  /**
   * A site without content has no content permissions to build.
   */
  public function testAfterTheInstallerWithoutContent(): void {
    $this->needsToolbar();
    $this->assertFalse($this->has('node'));
    $this->setTopToolbar(TRUE);

    \Drupal::moduleHandler()->invokeAll('modules_uninstalled', [['webship'], FALSE]);
    $this->assertFalse($this->has('navigation'));
    $this->assertTrue($this->has('toolbar'));
  }

  /**
   * Without the Toolbar module, the setting changes nothing: Navigation stays.
   */
  public function testNoToolbarKeepsNavigation(): void {
    if ($this->codebaseHasToolbar()) {
      $this->markTestSkipped('This codebase has the Toolbar module.');
    }
    $this->setTopToolbar(TRUE);
    $this->cron();
    \Drupal::service('module_installer')->install(['node']);
    \Drupal::service(NodeAccessRebuild::class)->setNeedsRebuild();
    \Drupal::moduleHandler()->invokeAll('modules_uninstalled', [['webship'], FALSE]);
    $this->assertTrue($this->has('navigation'));
    $this->assertFalse($this->has('toolbar'));
  }

}
