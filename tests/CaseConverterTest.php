<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\Traits\CaseConverter;
use PHPUnit\Framework\TestCase;

/**
 * Tests the CaseConverter trait.
 */
class CaseConverterTest extends TestCase {

  /**
   * A test double exposing the trait's protected methods.
   */
  private object $converter;

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    $this->converter = new class {
      use CaseConverter;

      public function toCamel(string $string): string {
        return $this->snakeToCamel($string);
      }

      public function toSnake(string $string): string {
        return $this->camelToSnake($string);
      }

      public function arrayToSnake(array $array): array {
        return $this->convertArrayKeysToSnake($array);
      }

    };
  }

  /**
   * Tests snake_case to camelCase string conversion.
   */
  public function testSnakeToCamel(): void {
    $this->assertEquals('roomName', $this->converter->toCamel('room_name'));
    $this->assertEquals('sipTrunkId', $this->converter->toCamel('sip_trunk_id'));
    $this->assertEquals('name', $this->converter->toCamel('name'));
    $this->assertEquals('agentExpectations', $this->converter->toCamel('agent_expectations'));
    // Already-camelCase input passes through unchanged.
    $this->assertEquals('roomName', $this->converter->toCamel('roomName'));
    $this->assertEquals('', $this->converter->toCamel(''));
  }

  /**
   * Tests camelCase to snake_case string conversion.
   */
  public function testCamelToSnake(): void {
    $this->assertEquals('room_name', $this->converter->toSnake('roomName'));
    $this->assertEquals('sip_trunk_id', $this->converter->toSnake('sipTrunkId'));
    $this->assertEquals('name', $this->converter->toSnake('name'));
    // Already-snake_case input passes through unchanged.
    $this->assertEquals('room_name', $this->converter->toSnake('room_name'));
    $this->assertEquals('', $this->converter->toSnake(''));
  }

  /**
   * Tests that string conversions are inverses of each other.
   */
  public function testRoundTrip(): void {
    foreach (['room_name', 'sip_trunk_id', 'agent_name', 'x', 'num_simulations'] as $snake) {
      $this->assertEquals($snake, $this->converter->toSnake($this->converter->toCamel($snake)));
    }
    foreach (['roomName', 'sipTrunkId', 'agentName', 'x'] as $camel) {
      $this->assertEquals($camel, $this->converter->toCamel($this->converter->toSnake($camel)));
    }
  }

  /**
   * Tests array key conversion to snake_case.
   */
  public function testConvertArrayKeysToSnake(): void {
    $result = $this->converter->arrayToSnake([
      'roomName' => 'my-room',
      'emptyTimeout' => 30,
      'plain' => TRUE,
    ]);

    $this->assertEquals([
      'room_name' => 'my-room',
      'empty_timeout' => 30,
      'plain' => TRUE,
    ], $result);
  }

  /**
   * Tests that array conversion recurses into nested arrays.
   *
   * Note: because conversion is recursive, user-keyed maps (attributes,
   * headers, tags) must not be passed through this helper. Classes that
   * carry such maps convert top-level keys only.
   */
  public function testArrayConversionIsRecursive(): void {
    $result = $this->converter->arrayToSnake([
      'outerKey' => [
        'innerKey' => [
          'deepestKey' => 1,
        ],
      ],
    ]);

    $this->assertEquals([
      'outer_key' => [
        'inner_key' => [
          'deepest_key' => 1,
        ],
      ],
    ], $result);
  }

  /**
   * Tests that list values and scalars survive conversion.
   */
  public function testArrayConversionPreservesValues(): void {
    $result = $this->converter->arrayToSnake([
      'stringList' => ['aB', 'cD'],
      'intValue' => 0,
      'falseValue' => FALSE,
      'nullValue' => NULL,
    ]);

    // Values are never rewritten, only keys; numeric list keys stay intact.
    $this->assertEquals(['aB', 'cD'], $result['string_list']);
    $this->assertSame(0, $result['int_value']);
    $this->assertFalse($result['false_value']);
    $this->assertNull($result['null_value']);
  }

}
