<?php

declare(strict_types=1);

namespace Drupal\avatar_space\EventSubscriber;

use Drupal\avatar_space\Hook\SpaceSetupHooks;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Recipe\RecipeAppliedEvent;
use Drupal\Core\State\StateInterface;
use Drupal\node\NodeAccessRebuild;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Finishes a space once its site template is applied.
 *
 * A site template (a recipe of the "Site" type) builds the content
 * permissions of the private people when it is applied: Drupal core's
 * installer, which installs a site straight from the template, leaves them to
 * be rebuilt by hand otherwise.
 *
 * A recipe can also install Navigation again. With "top_toolbar" on, the space
 * forgets that it already swapped the admin bar, so the next cron run swaps it
 * once more.
 */
final class RecipeAppliedSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly StateInterface $state,
    private readonly ?NodeAccessRebuild $nodeAccessRebuild = NULL,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [RecipeAppliedEvent::class => 'onRecipeApplied'];
  }

  /**
   * Builds the content permissions; forgets the swap when Navigation is back.
   */
  public function onRecipeApplied(RecipeAppliedEvent $event): void {
    // A site without the Node module has no content permissions, and no such
    // service.
    if ($event->recipe->type === 'Site' && $this->nodeAccessRebuild?->needsRebuild()) {
      $this->nodeAccessRebuild->rebuild();
    }
    if ($this->configFactory->get('avatar_space.settings')->get('top_toolbar') && $this->moduleHandler->moduleExists('navigation')) {
      $this->state->delete(SpaceSetupHooks::STATE_KEY);
    }
  }

}
