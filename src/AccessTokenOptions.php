<?php

namespace Agence104\LiveKit;

use Agence104\LiveKit\Traits\CaseConverter;

/**
 * Defines the options for the AccessToken.
 */
class AccessTokenOptions {
  use CaseConverter;

  /**
   * The amount of time before expiration expressed in seconds as numeric value.
   */
  protected ?int $ttl = NULL;

  /**
   * The display name for the participant, available as `Participant.name`.
   */
  protected ?string $name = NULL;

  /**
   * The Identity of the user, required for room join tokens.
   */
  protected ?string $identity = NULL;

  /**
   * Custom metadata to be passed to participants.
   */
  protected ?string $metadata = NULL;

  /**
   * Custom attributes to be passed to participants.
   */
  protected ?array $attributes = NULL;

  /**
   * Room configuration settings.
   */
  protected ?RoomConfiguration $roomConfig = NULL;

  /**
   * The participant kind (e.g. standard, ingress, egress, sip, agent).
   */
  protected ?string $kind = NULL;

  /**
   * Details of the participant kind (e.g. cloud_agent, forwarded).
   *
   * @var string[]|null
   */
  protected ?array $kindDetails = NULL;

  /**
   * Room preset to use if this participant initiates the room.
   */
  protected ?string $roomPreset = NULL;

  /**
   * AccessTokenOptions class constructor.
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
    if ($property === 'roomConfig' && is_array($value)) {
      return new RoomConfiguration($value);
    }
    return $value;
  }

  /**
   * Get the time to live of the token.
   *
   * @return int|null
   *   The time to live of the token.
   */
  public function getTtl(): ?int {
    return $this->ttl;
  }

  /**
   * Set the time to live of the token.
   *
   * @param int $ttl
   *   The time to live of the token.
   *
   * @return $this
   */
  public function setTtl(int $ttl): self {
    $this->ttl = $ttl;
    return $this;
  }

  /**
   * Get the display name for the participant.
   *
   * @return string|null
   *   The display name for the participant.
   */
  public function getName(): ?string {
    return $this->name;
  }

  /**
   * Set the display name for the participant.
   *
   * @param string|null $name
   *   The display name for the participant.
   *
   * @return $this
   */
  public function setName(?string $name): self {
    $this->name = $name;
    return $this;
  }

  /**
   * Get the identity of the participant.
   *
   * @return string|null
   *   The identity of the participant.
   */
  public function getIdentity(): ?string {
    return $this->identity;
  }

  /**
   * Set the identity of the participant.
   *
   * @param string $identity
   *   The identity of the participant.
   *
   * @return $this
   */
  public function setIdentity(string $identity): self {
    $this->identity = $identity;
    return $this;
  }

  /**
   * Get the metadata of the participant.
   *
   * @return string|null
   *   The metadata of the participant.
   */
  public function getMetadata(): ?string {
    return $this->metadata;
  }

  /**
   * Set the metadata of the participant.
   *
   * @param string|null $metadata
   *   The metadata of the participant.
   *
   * @return $this
   */
  public function setMetadata(?string $metadata): self {
    $this->metadata = $metadata;
    return $this;
  }

  /**
   * Get the attributes of the participant.
   *
   * @return array<string, string>|null
   *   The attributes of the participant.
   */
  public function getAttributes(): ?array {
    return $this->attributes;
  }

  /**
   * Set the attributes of the participant.
   *
   * @param array<string, string>|null $attributes
   *   The attributes of the participant.
   *
   * @return $this
   */
  public function setAttributes(?array $attributes): self {
    $this->attributes = $attributes;
    return $this;
  }

  /**
   * Get the room configuration.
   *
   * @return \Agence104\LiveKit\RoomConfiguration|null
   *   The room configuration.
   */
  public function getRoomConfig(): ?RoomConfiguration {
    return $this->roomConfig;
  }

  /**
   * Set the room configuration.
   *
   * @param \Agence104\LiveKit\RoomConfiguration|null $roomConfig
   *   The room configuration.
   *
   * @return $this
   */
  public function setRoomConfig(?RoomConfiguration $roomConfig): self {
    $this->roomConfig = $roomConfig;
    return $this;
  }

  /**
   * Get the participant kind.
   *
   * @return string|null
   *   The participant kind.
   */
  public function getKind(): ?string {
    return $this->kind;
  }

  /**
   * Set the participant kind.
   *
   * @param string|null $kind
   *   The participant kind (e.g. standard, ingress, egress, sip, agent).
   *
   * @return $this
   */
  public function setKind(?string $kind): self {
    $this->kind = $kind;
    return $this;
  }

  /**
   * Get the participant kind details.
   *
   * @return string[]|null
   *   The participant kind details.
   */
  public function getKindDetails(): ?array {
    return $this->kindDetails;
  }

  /**
   * Set the participant kind details.
   *
   * @param string[]|null $kindDetails
   *   Lowercase \Livekit\ParticipantInfo\KindDetail names, e.g.
   *   ['cloud_agent'] or ['connector_twilio'].
   *
   * @return $this
   */
  public function setKindDetails(?array $kindDetails): self {
    $this->kindDetails = $kindDetails;
    return $this;
  }

  /**
   * Get the room preset.
   *
   * @return string|null
   *   The room preset.
   */
  public function getRoomPreset(): ?string {
    return $this->roomPreset;
  }

  /**
   * Set the room preset.
   *
   * @param string|null $roomPreset
   *   The room preset to use if this participant initiates the room.
   *
   * @return $this
   */
  public function setRoomPreset(?string $roomPreset): self {
    $this->roomPreset = $roomPreset;
    return $this;
  }

}
