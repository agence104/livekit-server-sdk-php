<?php

namespace Agence104\LiveKit\Traits;

use Google\Protobuf\Duration;

/**
 * Converts plain second counts into protobuf Duration messages.
 */
trait DurationConverter {

  /**
   * Normalize a duration expressed as seconds or as a Duration message.
   *
   * @param \Google\Protobuf\Duration|int|null $value
   *   The duration, either a number of seconds or a Duration message.
   *
   * @return \Google\Protobuf\Duration|null
   *   The Duration message, or NULL when no value was given.
   */
  protected function toDuration(Duration|int|null $value): ?Duration {
    if ($value === NULL || $value instanceof Duration) {
      return $value;
    }
    return new Duration(['seconds' => $value]);
  }

}
