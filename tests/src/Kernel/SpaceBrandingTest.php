<?php

declare(strict_types=1);

namespace Drupal\Tests\avatar_space\Kernel;

use Drupal\avatar_space\SpaceBrands;
use Drupal\Core\Config\Action\ConfigActionException;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The "brandSpace" config action: a space's logo, favicon and colors.
 */
#[Group('avatar_space')]
#[RunTestsInSeparateProcesses]
final class SpaceBrandingTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['avatar_space', 'avatar_space_test', 'system'];

  /**
   * The spaces, by their keyword.
   */
  public static function spaces(): array {
    return array_map(static fn (string $space): array => [$space], array_combine(array_keys(SpaceBrands::SPACES), array_keys(SpaceBrands::SPACES)));
  }

  /**
   * Applies the action to a theme's settings, as a recipe does.
   */
  private function brand(string $configName, mixed $space): void {
    $this->container->get('plugin.manager.config_action')->applyAction('brandSpace', $configName, $space);
  }

  /**
   * Gin gets the logo and favicon of the space and its two colors.
   */
  #[DataProvider('spaces')]
  public function testGin(string $space): void {
    $this->config('gin.settings')
      ->set('preset_accent_color', 'blue')
      ->set('classic_toolbar', 'horizontal')
      ->save();

    $this->brand('gin.settings', $space);

    $brand = SpaceBrands::SPACES[$space];
    $settings = $this->config('gin.settings');
    $logo = $this->container->get('extension.path.resolver')->getPath('module', 'avatar_space') . '/images/' . $brand['logo'];
    $this->assertFileExists($this->root . '/' . $logo);
    $this->assertFalse($settings->get('logo.use_default'));
    $this->assertSame($logo, $settings->get('logo.path'));
    $this->assertFalse($settings->get('favicon.use_default'));
    $this->assertSame($logo, $settings->get('favicon.path'));
    $this->assertSame('image/svg+xml', $settings->get('favicon.mimetype'));
    $this->assertSame('custom', $settings->get('preset_accent_color'));
    $this->assertSame($brand['primary'], $settings->get('accent_color'));
    $this->assertSame('custom', $settings->get('preset_focus_color'));
    $this->assertSame($brand['hover'], $settings->get('focus_color'));
    // What the site builder chose besides stays, and Gin gets no UI Skins.
    $this->assertSame('horizontal', $settings->get('classic_toolbar'));
    $this->assertNull($settings->get('third_party_settings'));
  }

  /**
   * Default Admin gets the space's colors, and Navigation its logo.
   */
  #[DataProvider('spaces')]
  public function testDefaultAdmin(string $space): void {
    // Their settings schemas: Default Admin and Navigation are in core.
    $this->container->get('theme_installer')->install(['default_admin']);
    $this->container->get('module_installer')->install(['navigation']);
    $this->config('default_admin.settings')
      ->set('preset_accent_color', 'blue')
      ->set('layout_density', 'default')
      ->save();
    $this->config('navigation.settings')->set('logo.provider', 'default')->save();

    $this->brand('default_admin.settings', $space);

    $brand = SpaceBrands::SPACES[$space];
    $settings = $this->config('default_admin.settings');
    $logo = $this->container->get('extension.path.resolver')->getPath('module', 'avatar_space') . '/images/' . $brand['logo'];
    $this->assertSame('custom', $settings->get('preset_accent_color'));
    $this->assertSame($brand['primary'], $settings->get('accent_color'));
    $this->assertSame('custom', $settings->get('preset_focus_color'));
    $this->assertSame($brand['hover'], $settings->get('focus_color'));
    $this->assertSame('default', $settings->get('layout_density'));
    $navigation = $this->config('navigation.settings');
    $this->assertSame('custom', $navigation->get('logo.provider'));
    $this->assertSame($logo, $navigation->get('logo.path'));
  }

  /**
   * A UI Skins theme gets the logo and its design tokens, and keeps its own.
   */
  public function testUiSkinsTheme(): void {
    $this->config('ui_suite_uikit.settings')
      ->set('third_party_settings.ui_skins.css_variables', [
        'ui-suite-uikit-global-link-color' => [':root' => '#000000ff'],
        'ui-suite-uikit-global-font-size' => [':root' => '18px'],
      ])
      ->save();

    $this->brand('ui_suite_uikit.settings', 'family');

    $settings = $this->config('ui_suite_uikit.settings');
    $this->assertStringEndsWith('/images/family.svg', $settings->get('logo.path'));
    $this->assertStringEndsWith('/images/family.svg', $settings->get('favicon.path'));
    $variables = $settings->get('third_party_settings.ui_skins.css_variables');
    // The colors of the space win over the ones the theme had.
    $this->assertSame([':root' => '#9a3412ff'], $variables['ui-suite-uikit-global-link-color']);
    $this->assertSame([':root' => '#9a3412ff'], $variables['ui-suite-uikit-global-primary-background']);
    $this->assertSame([':root' => '#9a3412ff'], $variables['ui-suite-uikit-alert-primary-color']);
    $this->assertSame([':root' => '#7c2d12ff'], $variables['ui-suite-uikit-global-link-hover-color']);
    $this->assertSame([':root' => '#7c2d12ff'], $variables['ui-suite-uikit-global-primary-background-hover']);
    // The other variables of the theme stay.
    $this->assertSame([':root' => '18px'], $variables['ui-suite-uikit-global-font-size']);
    // Gin's colors are for Gin only.
    $this->assertNull($settings->get('accent_color'));
    $this->assertNull($settings->get('focus_color'));
  }

  /**
   * Branding a theme again changes the space, with nothing of the old one.
   */
  public function testChangeOfSpace(): void {
    $this->brand('gin.settings', 'school');
    $this->brand('gin.settings', 'company');

    $settings = $this->config('gin.settings');
    $this->assertStringEndsWith('/images/company.svg', $settings->get('logo.path'));
    $this->assertSame('#115e59', $settings->get('accent_color'));
    $this->assertSame('#134e4a', $settings->get('focus_color'));
  }

  /**
   * A value that is not a space is refused, and the settings stay.
   */
  #[DataProvider('notSpaces')]
  public function testUnknownSpace(mixed $value): void {
    try {
      $this->brand('gin.settings', $value);
      $this->fail('The action took a value that is not a space.');
    }
    catch (ConfigActionException $exception) {
      $this->assertStringContainsString('is not a space: use one of family, school, university, company, organization, club, clinic, dev, test.', $exception->getMessage());
    }
    $this->assertTrue($this->config('gin.settings')->isNew());
  }

  /**
   * Values that are not a space.
   */
  public static function notSpaces(): array {
    return [
      'another word' => ['hospital'],
      'a label' => ['School Space'],
      'empty' => [''],
      'a list' => [['school']],
      'nothing' => [NULL],
    ];
  }

}
