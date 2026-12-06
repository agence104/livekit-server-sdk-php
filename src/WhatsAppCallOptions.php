<?php

namespace Agence104\LiveKit;

use Agence104\LiveKit\Traits\DurationConverter;
use Google\Protobuf\Duration;

/**
 * Defines the options for WhatsApp calls (dial and accept).
 */
class WhatsAppCallOptions extends ConnectorCallOptions {
  use DurationConverter;

  /**
   * An arbitrary string for tracking and logging purposes.
   */
  protected ?string $whatsappBizOpaqueCallbackData = NULL;

  /**
   * Max time for the callee to answer the call.
   */
  protected ?Duration $ringingTimeout = NULL;

  /**
   * {@inheritdoc}
   */
  protected function convertPropertyValue(string $property, mixed $value): mixed {
    // Duration fields accept plain seconds.
    if ($property === 'ringingTimeout') {
      return $this->toDuration($value);
    }
    return $value;
  }

  /**
   * Get the WhatsApp biz opaque callback data.
   *
   * @return string|null
   *   The callback data.
   */
  public function getWhatsappBizOpaqueCallbackData(): ?string {
    return $this->whatsappBizOpaqueCallbackData;
  }

  /**
   * Set the WhatsApp biz opaque callback data.
   *
   * @param string|null $whatsappBizOpaqueCallbackData
   *   The callback data.
   *
   * @return $this
   */
  public function setWhatsappBizOpaqueCallbackData(?string $whatsappBizOpaqueCallbackData): static {
    $this->whatsappBizOpaqueCallbackData = $whatsappBizOpaqueCallbackData;
    return $this;
  }

  /**
   * Get the ringing timeout.
   *
   * @return \Google\Protobuf\Duration|null
   *   The ringing timeout.
   */
  public function getRingingTimeout(): ?Duration {
    return $this->ringingTimeout;
  }

  /**
   * Set the ringing timeout.
   *
   * @param \Google\Protobuf\Duration|int|null $ringingTimeout
   *   The ringing timeout.
   *
   * @return $this
   */
  public function setRingingTimeout(Duration|int|null $ringingTimeout): static {
    $this->ringingTimeout = $this->toDuration($ringingTimeout);
    return $this;
  }

}
