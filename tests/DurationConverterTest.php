<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\Traits\DurationConverter;
use Google\Protobuf\Duration;
use PHPUnit\Framework\TestCase;

/**
 * Tests the DurationConverter trait.
 */
class DurationConverterTest extends TestCase {

  /**
   * A test double exposing the trait's protected method.
   */
  private object $converter;

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    $this->converter = new class {
      use DurationConverter;

      public function convert(Duration|int|null $value): ?Duration {
        return $this->toDuration($value);
      }

    };
  }

  /**
   * Tests that an integer is wrapped into a Duration of that many seconds.
   */
  public function testWrapsSeconds(): void {
    $duration = $this->converter->convert(30);
    $this->assertInstanceOf(Duration::class, $duration);
    $this->assertEquals(30, $duration->getSeconds());
    $this->assertEquals(0, $duration->getNanos());
  }

  /**
   * Tests that zero seconds is preserved, not dropped.
   */
  public function testWrapsZeroSeconds(): void {
    $duration = $this->converter->convert(0);
    $this->assertInstanceOf(Duration::class, $duration);
    $this->assertEquals(0, $duration->getSeconds());
  }

  /**
   * Tests that a Duration message passes through as the same instance.
   */
  public function testDurationPassesThrough(): void {
    $duration = new Duration(['seconds' => 99, 'nanos' => 500]);
    $this->assertSame($duration, $this->converter->convert($duration));
  }

  /**
   * Tests that NULL stays NULL.
   */
  public function testNullStaysNull(): void {
    $this->assertNull($this->converter->convert(NULL));
  }

}
