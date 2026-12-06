<?php

namespace Agence104\LiveKit;

/**
 * Defines the inference grant for the access token.
 */
class InferenceGrant {

  /**
   * Permission to perform inference (LLM, STT, TTS).
   */
  protected ?bool $perform = NULL;

  /**
   * InferenceGrant class constructor.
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
   * Check if the perform permission is set.
   *
   * @return bool|null
   *   The perform permission value.
   */
  public function isPerform(): ?bool {
    return $this->perform;
  }

  /**
   * Set the perform permission.
   *
   * @param bool $perform
   *   The perform permission value.
   *
   * @return $this
   */
  public function setPerform(bool $perform = TRUE): self {
    $this->perform = $perform;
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
