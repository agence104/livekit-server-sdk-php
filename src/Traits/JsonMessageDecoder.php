<?php

namespace Agence104\LiveKit\Traits;

use Google\Protobuf\Internal\Message;

/**
 * Decodes protojson into protobuf messages.
 */
trait JsonMessageDecoder {

  /**
   * Merge protojson into a protobuf message.
   *
   * The pure-PHP protobuf runtime parses 64-bit and other integer fields
   * with bcmath, unless the protobuf extension replaces the runtime. Without
   * either, decoding would end in a fatal bccomp() error.
   *
   * @param \Google\Protobuf\Internal\Message $message
   *   The message to merge into.
   * @param string $json
   *   The protojson string.
   * @param bool $ignoreUnknownFields
   *   TRUE to ignore fields the message does not define.
   * @param string $subject
   *   What is being decoded, for the error message.
   *
   * @throws \Exception
   *   When the JSON does not match the message, or it carries integer
   *   fields and neither the bcmath nor the protobuf PHP extension is
   *   loaded.
   */
  protected function mergeJsonMessage(Message $message, string $json, bool $ignoreUnknownFields, string $subject): void {
    try {
      $message->mergeFromJsonString($json, $ignoreUnknownFields);
    }
    // Only messages with integer fields need bcmath, so check on failure
    // rather than up front. Other errors, such as malformed input, pass
    // through unchanged.
    catch (\Error $e) {
      if (function_exists('bccomp') || !preg_match('/undefined function [\w\\\\]*\bbc\w+\(\)/', $e->getMessage())) {
        throw $e;
      }
      throw new \Exception("Decoding $subject requires the bcmath or protobuf PHP extension.", 0, $e);
    }
  }

}
