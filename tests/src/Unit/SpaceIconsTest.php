<?php

declare(strict_types=1);

namespace Drupal\Tests\avatar_space\Unit;

use Drupal\avatar_space\SpaceIcons;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The icons and names of the space cards.
 */
#[Group('avatar_space')]
final class SpaceIconsTest extends UnitTestCase {

  /**
   * Each content type gets a fitting icon, and every icon has a path.
   */
  public function testIcons(): void {
    $this->assertSame('book', SpaceIcons::icon('homework'));
    $this->assertSame('people', SpaceIcons::icon('school_class'));
    $this->assertSame('calendar', SpaceIcons::icon('clinicappointment'));
    $this->assertSame('bug', SpaceIcons::icon('defect'));
    $this->assertSame('star', SpaceIcons::icon('something_else'));
    $this->assertSame('rocket', SpaceIcons::icon('homework', ['homework' => 'rocket']));
    foreach (SpaceIcons::ICONS as $icon) {
      $this->assertArrayHasKey($icon, SpaceIcons::PATHS);
    }
  }

  /**
   * The count of each card reads in the plural.
   */
  public function testPlural(): void {
    $this->assertSame('Projects', SpaceIcons::plural('Project'));
    $this->assertSame('Team members', SpaceIcons::plural('Team member'));
    $this->assertSame('Policies', SpaceIcons::plural('Policy'));
    $this->assertSame('Classes', SpaceIcons::plural('Class'));
    $this->assertSame('Homework', SpaceIcons::plural('Homework'));
    $this->assertSame('News', SpaceIcons::plural('News'));
  }

}
