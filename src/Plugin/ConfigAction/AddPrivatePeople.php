<?php

declare(strict_types=1);

namespace Drupal\avatar_space\Plugin\ConfigAction;

use Drupal\Core\Config\Action\Attribute\ConfigAction;
use Drupal\Core\Config\Action\ConfigActionException;
use Drupal\Core\Config\Action\ConfigActionPluginInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Adds content types to the private people, keeping the ones already there.
 *
 * So two spaces on one site both keep their people private, whichever is
 * applied last:
 * @code
 * avatar_space.settings:
 *   addPrivatePeople:
 *     - clubmember
 *     - clubbooking
 * @endcode
 */
#[ConfigAction(
  id: 'addPrivatePeople',
  admin_label: new TranslatableMarkup('Add content types to the private people'),
)]
final class AddPrivatePeople implements ConfigActionPluginInterface, ContainerFactoryPluginInterface {

  /**
   * Constructs the action.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static($container->get('config.factory'));
  }

  /**
   * {@inheritdoc}
   */
  public function apply(string $configName, mixed $value): void {
    if ($configName !== 'avatar_space.settings') {
      throw new ConfigActionException('addPrivatePeople works on avatar_space.settings only.');
    }
    $types = is_string($value) ? [$value] : $value;
    if (!is_array($types) || !$types || array_filter($types, static fn ($type) => !is_string($type) || !preg_match('/^[a-z0-9_]+$/', $type))) {
      throw new ConfigActionException('addPrivatePeople takes a content type, or a list of them.');
    }
    $config = $this->configFactory->getEditable($configName);
    $list = (array) $config->get('private_people');
    $config->set('private_people', array_values(array_unique([...$list, ...$types])))->save();
  }

}
