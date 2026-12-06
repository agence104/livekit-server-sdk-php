<?php

namespace Agence104\LiveKit;

use Agence104\LiveKit\Traits\CaseConverter;
use Agence104\LiveKit\Traits\DurationConverter;
use Google\Protobuf\Duration;

/**
 * Defines the options for transferring a SIP participant.
 */
class SIPTransferOptions {
  use CaseConverter;
  use DurationConverter;

  /**
   * Play dialtone to the SIP participant as an audible indicator of being
   * transferred.
   *
   * @deprecated Use $dialtone instead.
   */
  protected ?bool $playDialtone = NULL;

  /**
   * The dial tone to play, as a \Livekit\SIPDialtone value.
   *
   * Overrides playDialtone. SIP_DIALTONE_DISABLED is the protobuf default and
   * counts as unset, so with playDialtone TRUE the ETSI tone still plays.
   *
   * @see \Livekit\SIPDialtone for values.
   */
  protected ?int $dialtone = NULL;

  /**
   * Headers to add to the REFER SIP request.
   */
  protected ?array $headers = NULL;

  /**
   * Max time for the transfer destination to answer the call.
   */
  protected ?Duration $ringingTimeout = NULL;

  /**
   * SIPTransferOptions class constructor.
   *
   * @param array $properties
   *   A list of properties with values to assign upon initializing the class.
   */
  public function __construct(array $properties = []) {
    $this->assignProperties($properties);
  }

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
   * Get the play dialtone flag.
   *
   * @deprecated Use getDialtone() instead.
   *
   * @return bool|null
   *   The play dialtone flag.
   */
  public function getPlayDialtone(): ?bool {
    return $this->playDialtone;
  }

  /**
   * Set the play dialtone flag.
   *
   * @deprecated Use setDialtone() instead. TRUE plays the ETSI tone, like
   *   SIPDialtone::SIP_DIALTONE_ETSI, when no dial tone is set.
   *
   * @param bool|null $playDialtone
   *   Whether to play a dial tone.
   *
   * @return $this
   */
  public function setPlayDialtone(?bool $playDialtone): self {
    $this->playDialtone = $playDialtone;
    return $this;
  }

  /**
   * Get the dial tone.
   *
   * @return int|null
   *   The dial tone, as a \Livekit\SIPDialtone value.
   */
  public function getDialtone(): ?int {
    return $this->dialtone;
  }

  /**
   * Set the dial tone.
   *
   * @param int|null $dialtone
   *   The dial tone to play, as a \Livekit\SIPDialtone value, e.g.
   *   SIPDialtone::SIP_DIALTONE_AUTO to pick it from the called number's
   *   country.
   *
   * @return $this
   */
  public function setDialtone(?int $dialtone): self {
    $this->dialtone = $dialtone;
    return $this;
  }

  /**
   * Get the headers.
   *
   * @return array|null
   *   The headers.
   */
  public function getHeaders(): ?array {
    return $this->headers;
  }

  /**
   * Set the headers.
   *
   * @param array|null $headers
   *   The REFER SIP request headers.
   *
   * @return $this
   */
  public function setHeaders(?array $headers): self {
    $this->headers = $headers;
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
  public function setRingingTimeout(Duration|int|null $ringingTimeout): self {
    $this->ringingTimeout = $this->toDuration($ringingTimeout);
    return $this;
  }

  /**
   * Return the options that are set, keyed by request field name.
   *
   * @return array
   *   The TransferSIPParticipantRequest fields.
   */
  public function getData(): array {
    return $this->definedPropertiesToSnake();
  }
}
