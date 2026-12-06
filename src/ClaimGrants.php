<?php

namespace Agence104\LiveKit;

/**
 * Defines the claims and grants for the AccessToken.
 */
class ClaimGrants {

  /**
   * The display name of the participant.
   */
  protected ?string $name = NULL;

  /**
   * The Access Token Grants.
   */
  protected ?VideoGrant $videoGrant = NULL;

  /**
   * The SIP Access Token Grants.
   */
  protected ?SIPGrant $sipGrant = NULL;

  /**
   * The Agent Access Token Grants.
   */
  protected ?AgentGrant $agentGrant = NULL;

  /**
   * The Inference Access Token Grants.
   */
  protected ?InferenceGrant $inferenceGrant = NULL;

  /**
   * The Observability Access Token Grants.
   */
  protected ?ObservabilityGrant $observabilityGrant = NULL;

  /**
   * The participant kind.
   */
  protected ?string $kind = NULL;

  /**
   * Details about the participant kind.
   *
   * @var string[]|null
   */
  protected ?array $kindDetails = NULL;

  /**
   * The participant metadata.
   */
  protected ?string $metadata = NULL;

  /**
   * The SHA256 hash of the token.
   */
  protected ?string $sha256 = NULL;

  /**
   * Custom attributes to be passed to participants.
   */
  protected ?array $attributes = NULL;

  /**
   * Room preset to use if this participant initiates the room.
   */
  protected ?string $roomPreset = NULL;

  /**
   * Room configuration to use if this participant initiates the room.
   */
  protected ?RoomConfiguration $roomConfig = NULL;

  /**
   * ClaimGrants class constructor.
   *
   * @param array $properties
   *   A list of properties with values to assign upon initializing the class.
   *   Grants and the room configuration may be given as objects or as
   *   property arrays.
   */
  public function __construct(array $properties = []) {
    $classes = [
      'videoGrant' => VideoGrant::class,
      'sipGrant' => SIPGrant::class,
      'agentGrant' => AgentGrant::class,
      'inferenceGrant' => InferenceGrant::class,
      'observabilityGrant' => ObservabilityGrant::class,
      'roomConfig' => RoomConfiguration::class,
    ];
    foreach ($properties as $property => $value) {
      if (!property_exists($this, $property)) {
        continue;
      }
      if (isset($classes[$property]) && is_array($value)) {
        $value = new $classes[$property]($value);
      }
      elseif ($property === 'kindDetails' && is_array($value)) {
        $value = array_values($value);
      }
      $this->{$property} = $value;
    }
  }

  /**
   * Get the display name of the participant.
   *
   * @return string|null
   *   The display name of the participant.
   */
  public function getName(): ?string {
    return $this->name;
  }

  /**
   * Set the display name of the participant.
   *
   * @param string $name
   *   The display name of the participant.
   *
   * @return $this
   */
  public function setName(string $name): self {
    $this->name = $name;
    return $this;
  }

  /**
   * Get the video grant.
   *
   * @return null|\Agence104\LiveKit\VideoGrant
   *   The video grant.
   */
  public function getVideoGrant(): ?VideoGrant {
    return $this->videoGrant;
  }

  /**
   * Set the video grant.
   *
   * @param \Agence104\LiveKit\VideoGrant $videoGrant
   *   The video grant.
   *
   * @return $this
   */
  public function setVideoGrant(VideoGrant $videoGrant): self {
    $this->videoGrant = $videoGrant;
    return $this;
  }

  /**
   * Get the SIP grant.
   *
   * @return null|\Agence104\LiveKit\SIPGrant
   *   The SIP grant.
   */
  public function getSipGrant(): ?SIPGrant {
    return $this->sipGrant;
  }

  /**
   * Set the SIP grant.
   *
   * @param \Agence104\LiveKit\SIPGrant $sipGrant
   *   The SIP grant.
   *
   * @return $this
   */
  public function setSipGrant(SIPGrant $sipGrant): self {
    $this->sipGrant = $sipGrant;
    return $this;
  }

  /**
   * Get the agent grant.
   *
   * @return null|\Agence104\LiveKit\AgentGrant
   *   The agent grant.
   */
  public function getAgentGrant(): ?AgentGrant {
    return $this->agentGrant;
  }

  /**
   * Set the agent grant.
   *
   * @param \Agence104\LiveKit\AgentGrant $agentGrant
   *   The agent grant.
   *
   * @return $this
   */
  public function setAgentGrant(AgentGrant $agentGrant): self {
    $this->agentGrant = $agentGrant;
    return $this;
  }

  /**
   * Get the inference grant.
   *
   * @return null|\Agence104\LiveKit\InferenceGrant
   *   The inference grant.
   */
  public function getInferenceGrant(): ?InferenceGrant {
    return $this->inferenceGrant;
  }

  /**
   * Set the inference grant.
   *
   * @param \Agence104\LiveKit\InferenceGrant $inferenceGrant
   *   The inference grant.
   *
   * @return $this
   */
  public function setInferenceGrant(InferenceGrant $inferenceGrant): self {
    $this->inferenceGrant = $inferenceGrant;
    return $this;
  }

  /**
   * Get the observability grant.
   *
   * @return null|\Agence104\LiveKit\ObservabilityGrant
   *   The observability grant.
   */
  public function getObservabilityGrant(): ?ObservabilityGrant {
    return $this->observabilityGrant;
  }

  /**
   * Set the observability grant.
   *
   * @param \Agence104\LiveKit\ObservabilityGrant $observabilityGrant
   *   The observability grant.
   *
   * @return $this
   */
  public function setObservabilityGrant(ObservabilityGrant $observabilityGrant): self {
    $this->observabilityGrant = $observabilityGrant;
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
   * @param string $kind
   *   The participant kind.
   *
   * @return $this
   */
  public function setKind(string $kind): self {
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
   *   ['cloud_agent'] or ['connector_twilio']. Keys are dropped, so the
   *   claim is always a list.
   *
   * @return $this
   */
  public function setKindDetails(?array $kindDetails): self {
    $this->kindDetails = $kindDetails === NULL ? NULL : array_values($kindDetails);
    return $this;
  }

  /**
   * Get the metadata of the participant.
   *
   * @return null|string
   *   The metadata of the participant.
   */
  public function getMetadata(): ?string {
    return $this->metadata;
  }

  /**
   * Set the metadata of the participant.
   *
   * @param string $metadata
   *   The metadata of the participant.
   *
   * @return $this
   */
  public function setMetadata(string $metadata): self {
    $this->metadata = $metadata;
    return $this;
  }

  /**
   * Get the SHA256 hash of the AccessToken.
   *
   * @return string|null
   *   The SHA256 hash of the AccessToken, or NULL when it carries none.
   */
  public function getSha256(): ?string {
    return $this->sha256;
  }

  /**
   * Set the SHA256 hash of the AccessToken.
   *
   * @param string $sha256
   *   The SHA256 hash of the AccessToken.
   *
   * @return $this
   */
  public function setSha256(string $sha256): self {
    $this->sha256 = $sha256;
    return $this;
  }

  /**
   * Get the attributes of the participant.
   *
   * @return array<string, string>|null
   *   The attributes of the participant.
   */
  public function getAttributes(): ?array {
    return $this->attributes ? (array) $this->attributes : NULL;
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
   *   The room preset.
   *
   * @return $this
   */
  public function setRoomPreset(?string $roomPreset): self {
    $this->roomPreset = $roomPreset;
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
   * Return the object properties which have been defined as an array.
   *
   * @return array
   *   The object properties as an array.
   */
  public function getData(): array {
    $data = [
      'name' => $this->name,
      'kind' => $this->kind,
      'kindDetails' => $this->kindDetails === NULL ? NULL : array_values($this->kindDetails),
      'metadata' => $this->metadata,
      'sha256' => $this->sha256,
      'video' => $this->videoGrant ? $this->videoGrant->getData() : NULL,
      'sip' => $this->sipGrant ? $this->sipGrant->getData() : NULL,
      'agent' => $this->agentGrant ? $this->agentGrant->getData() : NULL,
      'inference' => $this->inferenceGrant ? $this->inferenceGrant->getData() : NULL,
      'observability' => $this->observabilityGrant ? $this->observabilityGrant->getData() : NULL,
      'attributes' => $this->attributes,
      'roomPreset' => $this->roomPreset,
      'roomConfig' => $this->roomConfig ? $this->roomConfig->getData() : NULL,
    ];

    // Drop unset values, empty strings and empty collections, while keeping
    // falsy-but-meaningful scalars such as the string "0".
    return array_filter($data, function ($v) {
      return $v !== NULL && $v !== '' && $v !== [];
    });
  }

}
