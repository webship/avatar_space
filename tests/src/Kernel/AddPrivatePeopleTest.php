<?php

declare(strict_types=1);

namespace Drupal\Tests\avatar_space\Kernel;

use Drupal\Core\Config\Action\ConfigActionException;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Two spaces on one site both keep their people private.
 */
#[Group('avatar_space')]
#[RunTestsInSeparateProcesses]
final class AddPrivatePeopleTest extends KernelTestBase {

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
   * Applies the action, as a recipe does.
   */
  private function add(mixed $value, string $configName = 'avatar_space.settings'): void {
    $this->container->get('plugin.manager.config_action')->applyAction('addPrivatePeople', $configName, $value);
  }

  /**
   * A second space adds its types; nothing is lost or listed twice.
   */
  public function testAdd(): void {
    $this->add(['clubmember', 'clubbooking']);
    $this->add(['clinicpatient', 'clubmember']);
    $this->add('teammember');
    $this->assertSame(
      ['clubmember', 'clubbooking', 'clinicpatient', 'teammember'],
      $this->config('avatar_space.settings')->get('private_people'),
    );
  }

  /**
   * Wrong values are refused.
   */
  public function testRefused(): void {
    foreach ([[], [''], ['Not a type'], [3], NULL] as $value) {
      try {
        $this->add($value);
        $this->fail('A wrong value was accepted.');
      }
      catch (ConfigActionException) {
      }
    }
    $this->expectException(ConfigActionException::class);
    $this->add(['clubmember'], 'system.site');
  }

}
