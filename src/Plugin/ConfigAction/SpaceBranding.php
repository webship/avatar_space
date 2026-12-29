<?php

declare(strict_types=1);

namespace Drupal\avatar_space\Plugin\ConfigAction;

use Drupal\avatar_space\SpaceBrands;
use Drupal\Core\Config\Action\Attribute\ConfigAction;
use Drupal\Core\Config\Action\ConfigActionException;
use Drupal\Core\Config\Action\ConfigActionPluginInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ExtensionPathResolver;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Brands a theme for a space: its logo, favicon and colors.
 *
 * In a recipe, on a theme's settings: Default Admin (and Gin) get their
 * accent and focus colors, and Navigation the space's logo; a UI Skins theme
 * such as UI Suite UIkit gets its design tokens.
 * @code
 * default_admin.settings:
 *   brandSpace: family
 * @endcode
 */
#[ConfigAction(
  id: 'brandSpace',
  admin_label: new TranslatableMarkup('Brand a space: its logo and colors'),
)]
final class SpaceBranding implements ConfigActionPluginInterface, ContainerFactoryPluginInterface {

  /**
   * Constructs the action.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly ExtensionPathResolver $extensionPathResolver,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $container->get('config.factory'),
      $container->get('extension.path.resolver'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function apply(string $configName, mixed $value): void {
    $space = is_string($value) ? $value : '';
    if (!isset(SpaceBrands::SPACES[$space])) {
      throw new ConfigActionException(sprintf('"%s" is not a space: use one of %s.', $space, implode(', ', array_keys(SpaceBrands::SPACES))));
    }
    $logo = $this->extensionPathResolver->getPath('module', 'avatar_space') . '/images/' . SpaceBrands::SPACES[$space]['logo'];
    $config = $this->configFactory->getEditable($configName);
    $config->set('logo.use_default', FALSE)
      ->set('logo.path', $logo)
      ->set('favicon.use_default', FALSE)
      ->set('favicon.path', $logo)
      ->set('favicon.mimetype', 'image/svg+xml');
    $brand = SpaceBrands::SPACES[$space];
    if (in_array($configName, ['default_admin.settings', 'gin.settings'], TRUE)) {
      // Default Admin, Drupal core's administration theme, and Gin before it:
      // their accent and focus colors.
      $config->set('preset_accent_color', 'custom')
        ->set('accent_color', $brand['primary'])
        ->set('preset_focus_color', 'custom')
        ->set('focus_color', $brand['hover']);
    }
    else {
      // UI Suite UIkit and other UI Skins themes: the design tokens.
      $variables = (array) $config->get('third_party_settings.ui_skins.css_variables');
      $config->set('third_party_settings.ui_skins.css_variables', SpaceBrands::cssVariables($space) + $variables);
    }
    $config->save();

    // Navigation: the space's logo at the top of the sidebar.
    $navigation = $this->configFactory->getEditable('navigation.settings');
    if (!$navigation->isNew()) {
      $navigation->set('logo.provider', 'custom')
        ->set('logo.path', $logo)
        ->save();
    }

    // Gin Login, with Default Admin or Gin: the space's icon and log-in image
    // on the log-in pages.
    $login = $this->configFactory->getEditable('gin_login.settings');
    if (!$login->isNew()) {
      $images = $this->extensionPathResolver->getPath('module', 'avatar_space') . '/images/';
      $login->set('logo.use_default', FALSE)
        ->set('logo.path', $logo)
        ->set('brand_image.use_default', FALSE)
        ->set('brand_image.path', $images . $brand['login'])
        ->save();
    }
  }

}
