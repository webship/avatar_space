<?php

declare(strict_types=1);

namespace Drupal\Tests\avatar_space\Kernel;

use Drupal\avatar_space\Hook\SpaceSetupHooks;
use Drupal\Core\Recipe\Recipe;
use Drupal\Core\Recipe\RecipeAppliedEvent;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\NodeAccessRebuild;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests what Avatar Space does when a recipe is applied.
 *
 * A site template builds the content permissions; a recipe that brings
 * Navigation back makes the next cron swap it again.
 */
#[Group('avatar_space')]
#[RunTestsInSeparateProcesses]
final class RecipeAppliedTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['avatar_space', 'system', 'user', 'node'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['avatar_space']);
  }

  /**
   * Fires the event a recipe fires when it is applied.
   */
  private function applied(string $recipe = 'administrator_role'): void {
    $recipe = Recipe::createFromDirectory($this->root . '/core/recipes/' . $recipe);
    $this->container->get('event_dispatcher')->dispatch(new RecipeAppliedEvent($recipe));
  }

  /**
   * The swap is forgotten only when it is wanted and Navigation is back.
   */
  public function testForgetsTheSwap(): void {
    $state = $this->container->get('state');
    $settings = $this->config('avatar_space.settings');

    // Swapped, setting on, no Navigation: nothing to do.
    $settings->set('top_toolbar', TRUE)->save();
    $state->set(SpaceSetupHooks::STATE_KEY, TRUE);
    $this->applied();
    $this->assertTrue($state->get(SpaceSetupHooks::STATE_KEY));

    // Navigation is back: the next cron swaps it again.
    $this->container->get('module_installer')->install(['navigation']);
    $this->applied();
    $this->assertNull($this->container->get('state')->get(SpaceSetupHooks::STATE_KEY));

    // With the setting off, a site keeps its Navigation.
    $this->container->get('state')->set(SpaceSetupHooks::STATE_KEY, FALSE);
    $this->config('avatar_space.settings')->set('top_toolbar', FALSE)->save();
    $this->applied();
    $this->assertFalse($this->container->get('state')->get(SpaceSetupHooks::STATE_KEY));
  }

  /**
   * A site template builds the content permissions; other recipes do not.
   */
  public function testSiteTemplateBuildsTheContentPermissions(): void {
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $rebuild = $this->container->get(NodeAccessRebuild::class);
    $rebuild->setNeedsRebuild();

    // A recipe that is not a site template leaves them to be rebuilt.
    $this->applied();
    $this->assertTrue($this->container->get(NodeAccessRebuild::class)->needsRebuild());

    // Drupal core's Standard recipe is a site template.
    $this->applied('standard');
    $this->assertFalse($this->container->get(NodeAccessRebuild::class)->needsRebuild());
  }

}
