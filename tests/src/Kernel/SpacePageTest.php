<?php

declare(strict_types=1);

namespace Drupal\Tests\avatar_space\Kernel;

use Drupal\avatar_space\Hook\SpacePageHooks;
use Drupal\Core\Theme\ActiveTheme;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The pages of a space: the tabs of the main menu, on Gin only.
 */
#[Group('avatar_space')]
#[RunTestsInSeparateProcesses]
final class SpacePageTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['avatar_space', 'system'];

  /**
   * The library of the tabs goes on the pages Gin draws, and no other.
   */
  public function testLibraryOnGinOnly(): void {
    $this->assertSame(['avatar_space/space'], $this->attachmentsOn('gin')['#attached']['library']);
    foreach (['claro', 'olivero', 'gin_login'] as $theme) {
      $this->assertSame([], $this->attachmentsOn($theme), $theme);
    }
  }

  /**
   * Returns what the module attaches to a page a theme draws.
   */
  private function attachmentsOn(string $theme): array {
    $theme_manager = $this->createMock(ThemeManagerInterface::class);
    $theme_manager->method('getActiveTheme')->willReturn(new ActiveTheme(['name' => $theme]));
    $attachments = [];
    (new SpacePageHooks($theme_manager))->pageAttachments($attachments);
    return $attachments;
  }

  /**
   * The library is the module's style sheet, and the file is there.
   */
  public function testLibrary(): void {
    $library = $this->container->get('library.discovery')->getLibraryByName('avatar_space', 'space');
    $this->assertNotFalse($library);
    $this->assertCount(1, $library['css']);
    $this->assertStringEndsWith('/css/space.css', $library['css'][0]['data']);
    $this->assertFileExists($this->root . '/' . $library['css'][0]['data']);
  }

  /**
   * The settings a new site starts with, and the permission.
   */
  public function testDefaults(): void {
    $this->installConfig(['avatar_space']);
    $settings = $this->config('avatar_space.settings');
    $this->assertFalse($settings->get('top_toolbar'));
    $this->assertSame([], $settings->get('private_people'));
    $this->assertSame('field_account', $settings->get('account_field'));

    $this->enableModules(['user']);
    $permissions = $this->container->get('user.permissions')->getPermissions();
    $this->assertArrayHasKey('view private people', $permissions);
    $this->assertSame('avatar_space', $permissions['view private people']['provider']);
  }

}
