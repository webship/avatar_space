<?php

declare(strict_types=1);

namespace Drupal\avatar_space;

/**
 * The colors and logo of each space.
 *
 * Every primary color has a contrast of 7:1 or more against white, so links
 * and buttons in it meet WCAG 2.2 AAA, as the UI Suite UIkit tokens ask.
 */
final class SpaceBrands {

  /**
   * The spaces: their label, logo file and colors (#rrggbb).
   */
  public const SPACES = [
    'family' => [
      'label' => 'Family Space',
      'logo' => 'family.svg',
      'login' => 'login-family.jpg',
      'primary' => '#9a3412',
      'hover' => '#7c2d12',
    ],
    'school' => [
      'label' => 'School Space',
      'logo' => 'school.svg',
      'login' => 'login-school.jpg',
      'primary' => '#1e40af',
      'hover' => '#1e3a8a',
    ],
    'university' => [
      'label' => 'University Space',
      'logo' => 'university.svg',
      'login' => 'login-university.jpg',
      'primary' => '#4c1d95',
      'hover' => '#3b0764',
    ],
    'company' => [
      'label' => 'Company Space',
      'logo' => 'company.svg',
      'login' => 'login-company.jpg',
      'primary' => '#115e59',
      'hover' => '#134e4a',
    ],
    'organization' => [
      'label' => 'Organization Space',
      'logo' => 'organization.svg',
      'login' => 'login-organization.jpg',
      'primary' => '#166534',
      'hover' => '#14532d',
    ],
    'club' => [
      'label' => 'Club Space',
      'logo' => 'club.svg',
      'login' => 'login-club.jpg',
      'primary' => '#9f1239',
      'hover' => '#881337',
    ],
    'clinic' => [
      'label' => 'Clinic Space',
      'logo' => 'clinic.svg',
      'login' => 'login-clinic.jpg',
      'primary' => '#075985',
      'hover' => '#0c4a6e',
    ],
    'dev' => [
      'label' => 'Dev Space',
      'logo' => 'dev.svg',
      'login' => 'login-dev.jpg',
      'primary' => '#3730a3',
      'hover' => '#312e81',
    ],
    'test' => [
      'label' => 'Test Space',
      'logo' => 'test.svg',
      'login' => 'login-test.jpg',
      'primary' => '#9d174d',
      'hover' => '#831843',
    ],
  ];

  /**
   * The UI Skins CSS variables of UI Suite UIkit a space sets, by color.
   */
  public const VARIABLES = [
    'primary' => [
      'ui-suite-uikit-global-primary-background',
      'ui-suite-uikit-global-link-color',
      'ui-suite-uikit-alert-primary-color',
    ],
    'hover' => [
      'ui-suite-uikit-global-primary-background-hover',
      'ui-suite-uikit-global-link-hover-color',
    ],
  ];

  /**
   * Returns the CSS variables of a space, as UI Skins stores them.
   *
   * @return array<string, array<string, string>>
   *   Variable ID => [':root' => '#rrggbbaa'].
   */
  public static function cssVariables(string $space): array {
    $brand = self::SPACES[$space];
    $variables = [];
    foreach (self::VARIABLES as $color => $ids) {
      foreach ($ids as $id) {
        $variables[$id] = [':root' => $brand[$color] . 'ff'];
      }
    }
    return $variables;
  }

}
