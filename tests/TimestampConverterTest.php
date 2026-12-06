<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\Traits\TimestampConverter;
use Google\Protobuf\Timestamp;
use PHPUnit\Framework\TestCase;

/**
 * Tests the TimestampConverter trait.
 */
class TimestampConverterTest extends TestCase {

  /**
   * A test double exposing the trait's protected method.
   */
  private object $converter;

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    $this->converter = new class {
      use TimestampConverter;

      public function convert(Timestamp|\DateTimeInterface|int|null $value): ?Timestamp {
        return $this->toTimestamp($value);
      }

    };
  }

  /**
   * Tests that Unix seconds are wrapped into a Timestamp.
   */
  public function testWrapsSeconds(): void {
    $timestamp = $this->converter->convert(1700000000);
    $this->assertInstanceOf(Timestamp::class, $timestamp);
    $this->assertEquals(1700000000, $timestamp->getSeconds());
    $this->assertEquals(0, $timestamp->getNanos());
  }

  /**
   * Tests that DateTime objects convert with sub-second precision.
   */
  public function testConvertsDateTime(): void {
    $date = new \DateTimeImmutable('2024-01-02T03:04:05.678901Z');
    $timestamp = $this->converter->convert($date);
    $this->assertEquals($date->getTimestamp(), $timestamp->getSeconds());
    $this->assertEquals(678901000, $timestamp->getNanos());

    // Mutable DateTime objects are accepted too.
    $mutable = new \DateTime('@1700000000');
    $this->assertEquals(1700000000, $this->converter->convert($mutable)->getSeconds());
  }

  /**
   * Tests that a Timestamp message passes through as the same instance.
   */
  public function testTimestampPassesThrough(): void {
    $timestamp = new Timestamp(['seconds' => 99, 'nanos' => 500]);
    $this->assertSame($timestamp, $this->converter->convert($timestamp));
  }

  /**
   * Tests that NULL stays NULL.
   */
  public function testNullStaysNull(): void {
    $this->assertNull($this->converter->convert(NULL));
  }

}
