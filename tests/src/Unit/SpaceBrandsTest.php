<?php

declare(strict_types=1);

namespace Drupal\Tests\avatar_space\Unit;

use Drupal\avatar_space\SpaceBrands;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * The colors and logo of each space.
 */
#[Group('avatar_space')]
final class SpaceBrandsTest extends UnitTestCase {

  /**
   * The spaces, by their keyword.
   */
  public static function spaces(): array {
    return [
      'family' => ['family', 'Family Space'],
      'school' => ['school', 'School Space'],
      'university' => ['university', 'University Space'],
      'company' => ['company', 'Company Space'],
      'organization' => ['organization', 'Organization Space'],
      'club' => ['club', 'Club Space'],
      'clinic' => ['clinic', 'Clinic Space'],
      'dev' => ['dev', 'Dev Space'],
      'test' => ['test', 'Test Space'],
    ];
  }

  /**
   * These spaces, and no other.
   */
  public function testSpaces(): void {
    $this->assertSame(array_keys(self::spaces()), array_keys(SpaceBrands::SPACES));
  }

  /**
   * A space has a label, a logo that is in the module, and two colors.
   */
  #[DataProvider('spaces')]
  public function testBrand(string $space, string $label): void {
    $brand = SpaceBrands::SPACES[$space];
    $this->assertSame($label, $brand['label']);
    $this->assertSame($space . '.svg', $brand['logo']);
    $logo = dirname(__DIR__, 3) . '/images/' . $brand['logo'];
    $this->assertFileExists($logo);
    $this->assertSame('login-' . $space . '.jpg', $brand['login']);
    $this->assertFileExists(dirname(__DIR__, 3) . '/images/' . $brand['login']);
    $this->assertStringContainsString('<svg', (string) file_get_contents($logo));
    $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $brand['primary']);
    $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $brand['hover']);
    $this->assertNotSame($brand['primary'], $brand['hover']);
  }

  /**
   * Links and buttons in a space's colors meet WCAG 2.2 AAA on white.
   */
  #[DataProvider('spaces')]
  public function testContrast(string $space, string $label): void {
    foreach (['primary', 'hover'] as $color) {
      $contrast = 1.05 / (self::luminance(SpaceBrands::SPACES[$space][$color]) + 0.05);
      $this->assertGreaterThanOrEqual(7.0, $contrast, sprintf('The %s color of the %s space against white.', $color, $space));
    }
  }

  /**
   * The UI Skins variables of a space: its colors, opaque, on :root.
   */
  #[DataProvider('spaces')]
  public function testCssVariables(string $space, string $label): void {
    $brand = SpaceBrands::SPACES[$space];
    $variables = SpaceBrands::cssVariables($space);
    $this->assertSame([
      'ui-suite-uikit-global-primary-background',
      'ui-suite-uikit-global-link-color',
      'ui-suite-uikit-alert-primary-color',
      'ui-suite-uikit-global-primary-background-hover',
      'ui-suite-uikit-global-link-hover-color',
    ], array_keys($variables));
    $this->assertSame([':root' => $brand['primary'] . 'ff'], $variables['ui-suite-uikit-global-link-color']);
    $this->assertSame([':root' => $brand['primary'] . 'ff'], $variables['ui-suite-uikit-global-primary-background']);
    $this->assertSame([':root' => $brand['hover'] . 'ff'], $variables['ui-suite-uikit-global-link-hover-color']);
    $this->assertSame([':root' => $brand['hover'] . 'ff'], $variables['ui-suite-uikit-global-primary-background-hover']);
  }

  /**
   * Returns the relative luminance of a #rrggbb color (WCAG 2.2).
   */
  private static function luminance(string $color): float {
    $channels = array_map(static function (string $hex): float {
      $value = hexdec($hex) / 255;
      return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }, str_split(ltrim($color, '#'), 2));
    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
  }

}
