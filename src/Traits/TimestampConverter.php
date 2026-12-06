<?php

namespace Agence104\LiveKit\Traits;

use Google\Protobuf\Timestamp;

/**
 * Converts Unix seconds or DateTime objects into protobuf Timestamp messages.
 */
trait TimestampConverter {

  /**
   * Normalize a point in time given as seconds, a DateTime or a Timestamp.
   *
   * @param \Google\Protobuf\Timestamp|\DateTimeInterface|int|null $value
   *   The point in time: Unix seconds, a DateTime object, or a Timestamp
   *   message.
   *
   * @return \Google\Protobuf\Timestamp|null
   *   The Timestamp message, or NULL when no value was given.
   */
  protected function toTimestamp(Timestamp|\DateTimeInterface|int|null $value): ?Timestamp {
    if ($value === NULL || $value instanceof Timestamp) {
      return $value;
    }
    if ($value instanceof \DateTimeInterface) {
      return new Timestamp([
        'seconds' => $value->getTimestamp(),
        'nanos' => (int) $value->format('u') * 1000,
      ]);
    }
    return new Timestamp(['seconds' => $value]);
  }

}
