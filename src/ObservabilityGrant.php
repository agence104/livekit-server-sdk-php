<?php

namespace Agence104\LiveKit;

/**
 * Defines the observability grant for the access token.
 */
class ObservabilityGrant {

  /**
   * Permission to publish observability data on all observability routes,
   * including client SDK telemetry.
   */
  protected ?bool $write = NULL;

  /**
   * Permission to publish client SDK telemetry only. Write already includes
   * this access.
   */
  protected ?bool $clientWrite = NULL;

  /**
   * ObservabilityGrant class constructor.
   *
   * @param array $properties
   *   A list of properties with values to assign upon initializing the class.
   */
  public function __construct(array $properties = []) {
    foreach ($properties as $property => $value) {
      if (property_exists($this, $property)) {
        $this->{$property} = $value;
      }
    }
  }

  /**
   * Check if the write permission is set.
   *
   * @return bool|null
   *   The write permission value.
   */
  public function isWrite(): ?bool {
    return $this->write;
  }

  /**
   * Set the write permission.
   *
   * @param bool $write
   *   The write permission value.
   *
   * @return $this
   */
  public function setWrite(bool $write = TRUE): self {
    $this->write = $write;
    return $this;
  }

  /**
   * Check if the client write permission is set.
   *
   * @return bool|null
   *   The client write permission value.
   */
  public function isClientWrite(): ?bool {
    return $this->clientWrite;
  }

  /**
   * Set the client write permission.
   *
   * @param bool $clientWrite
   *   The client write permission value.
   *
   * @return $this
   */
  public function setClientWrite(bool $clientWrite = TRUE): self {
    $this->clientWrite = $clientWrite;
    return $this;
  }

  /**
   * Return the object properties which have been defined as an array.
   *
   * @return array
   *   The object properties.
   */
  public function getData(): array {
    return array_filter(
      get_object_vars($this),
      function ($v) {
        return !is_null($v);
      }
    );
  }

}
