<?php

declare(strict_types=1);

namespace Drupal\Tests\avatar_space\Unit;

use Drupal\avatar_space\SpaceBrands;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * The characters of each space: the dressed Druplicon and the options.
 */
#[Group('avatar_space')]
final class SpaceCharactersTest extends UnitTestCase {

  /**
   * The spaces with a dressed Druplicon and what each wears.
   *
   * Dev Space keeps the plain Druplicon of the Avatar module.
   */
  public static function spaces(): array {
    return [
      'family' => ['family', ['HeartPin']],
      'school' => ['school', ['Pencil', 'Book']],
      'university' => ['university', ['Cap', 'Tassel']],
      'company' => ['company', ['BowTie']],
      'organization' => ['organization', ['Pin', 'PinHeart']],
      'club' => ['club', ['Cap', 'CapBill', 'Whistle', 'WhistleCord']],
      'clinic' => ['clinic', ['Cap', 'Cross']],
      'test' => ['test', ['Cap', 'MagnifierRing', 'MagnifierLens']],
    ];
  }

  /**
   * Every space but Dev Space has a dressed Druplicon.
   */
  public function testSpaces(): void {
    $this->assertSame(array_values(array_diff(array_keys(SpaceBrands::SPACES), ['dev'])), array_keys(self::spaces()));
  }

  /**
   * A space's default character is its dressed Druplicon, with its pictures.
   */
  #[DataProvider('spaces')]
  public function testDefaultCharacter(string $space, array $wear): void {
    $module = dirname(__DIR__, 3);
    $name = 'druplicon_' . $space;
    $this->assertFileExists($module . '/images/' . $name . '.png');
    $this->assertFileExists($module . '/images/' . $name . '-face.png');
    $json = self::vrm($module . '/models/' . $name . '.vrm');
    $vrm = $json['extensions']['VRMC_vrm'];
    $this->assertSame('1.0', $vrm['specVersion']);
    $this->assertStringStartsWith('Druplicon ', $vrm['meta']['name']);
    $this->assertArrayHasKey('head', $vrm['humanoid']['humanBones']);
    // The Druplicon's own shape and face, and what the space wears.
    $nodes = array_column($json['nodes'], 'name');
    foreach (['Drop', 'DropOutline', 'Face', 'Meridians', ...$wear] as $part) {
      $this->assertContains($part, $nodes, sprintf('%s has its %s.', $name, $part));
    }
  }

  /**
   * The other characters stay as options: the space's drop friends.
   */
  #[DataProvider('spaces')]
  public function testOptions(string $space, array $wear): void {
    $module = dirname(__DIR__, 3);
    foreach (['drop_' . $space, 'drop_' . $space . '_girl'] as $name) {
      $this->assertFileExists($module . '/models/' . $name . '.vrm');
      $this->assertFileExists($module . '/images/' . $name . '.png');
      $this->assertFileExists($module . '/images/' . $name . '-face.png');
    }
  }

  /**
   * Returns the glTF JSON of a VRM (binary glTF) file.
   */
  private static function vrm(string $file): array {
    $data = (string) file_get_contents($file);
    if (substr($data, 0, 4) !== 'glTF') {
      self::fail(sprintf('%s is not a binary glTF file.', basename($file)));
    }
    $length = unpack('V', substr($data, 12, 4))[1];
    return json_decode(substr($data, 20, $length), TRUE, 512, JSON_THROW_ON_ERROR);
  }

}
