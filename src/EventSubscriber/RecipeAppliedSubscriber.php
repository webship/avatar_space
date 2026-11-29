<?php

declare(strict_types=1);

namespace Drupal\avatar_space\EventSubscriber;

use Drupal\avatar_space\Hook\SpaceSetupHooks;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Recipe\RecipeAppliedEvent;
use Drupal\Core\State\StateInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Takes the top toolbar back after a recipe brought Navigation again.
 *
 * Applying a second space (or any recipe built on Drupal CMS) installs
 * Navigation again. With "top_toolbar" on, the space forgets that it already
 * swapped the admin bar, so the next cron run swaps it once more.
 */
final class RecipeAppliedSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly StateInterface $state,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [RecipeAppliedEvent::class => 'onRecipeApplied'];
  }

  /**
   * Forgets the swap when Navigation is back and the top toolbar is wanted.
   */
  public function onRecipeApplied(RecipeAppliedEvent $event): void {
    if ($this->configFactory->get('avatar_space.settings')->get('top_toolbar') && $this->moduleHandler->moduleExists('navigation')) {
      $this->state->delete(SpaceSetupHooks::STATE_KEY);
    }
  }

}
