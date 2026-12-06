<?php

namespace Agence104\LiveKit;

use Agence104\LiveKit\Traits\CaseConverter;

/**
 * Defines the options shared by all connector calls.
 */
abstract class ConnectorCallOptions {
  use CaseConverter;

  /**
   * The LiveKit room to connect this call to.
   */
  protected ?string $roomName = NULL;

  /**
   * Agents to dispatch the call to.
   *
   * @var \Agence104\LiveKit\RoomAgentDispatch[]|null
   */
  protected ?array $agents = NULL;

  /**
   * Identity of the participant in the LiveKit room.
   */
  protected ?string $participantIdentity = NULL;

  /**
   * Display name of the participant.
   */
  protected ?string $participantName = NULL;

  /**
   * User-defined metadata attached to the participant.
   */
  protected ?string $participantMetadata = NULL;

  /**
   * User-defined attributes attached to the participant.
   */
  protected ?array $participantAttributes = NULL;

  /**
   * Country where the call terminates (ISO 3166-1 alpha-2).
   */
  protected ?string $destinationCountry = NULL;

  /**
   * ConnectorCallOptions class constructor.
   *
   * @param array $properties
   *   A list of properties with values to assign upon initializing the class.
   */
  public function __construct(array $properties = []) {
    $this->assignProperties($properties);
  }

  /**
   * Get the room name.
   *
   * @return string|null
   *   The room name.
   */
  public function getRoomName(): ?string {
    return $this->roomName;
  }

  /**
   * Set the room name.
   *
   * @param string|null $roomName
   *   The room name.
   *
   * @return $this
   */
  public function setRoomName(?string $roomName): static {
    $this->roomName = $roomName;
    return $this;
  }

  /**
   * Get the agents.
   *
   * @return \Agence104\LiveKit\RoomAgentDispatch[]|null
   *   The agents array.
   */
  public function getAgents(): ?array {
    return $this->agents;
  }

  /**
   * Set the agents.
   *
   * @param \Agence104\LiveKit\RoomAgentDispatch[]|null $agents
   *   The agents array. Entries may take any form accepted by
   *   RoomAgentDispatch::from().
   *
   * @return $this
   */
  public function setAgents(?array $agents): static {
    $this->agents = $agents;
    return $this;
  }

  /**
   * Get the participant identity.
   *
   * @return string|null
   *   The participant identity.
   */
  public function getParticipantIdentity(): ?string {
    return $this->participantIdentity;
  }

  /**
   * Set the participant identity.
   *
   * @param string|null $participantIdentity
   *   The participant identity.
   *
   * @return $this
   */
  public function setParticipantIdentity(?string $participantIdentity): static {
    $this->participantIdentity = $participantIdentity;
    return $this;
  }

  /**
   * Get the participant name.
   *
   * @return string|null
   *   The participant name.
   */
  public function getParticipantName(): ?string {
    return $this->participantName;
  }

  /**
   * Set the participant name.
   *
   * @param string|null $participantName
   *   The participant name.
   *
   * @return $this
   */
  public function setParticipantName(?string $participantName): static {
    $this->participantName = $participantName;
    return $this;
  }

  /**
   * Get the participant metadata.
   *
   * @return string|null
   *   The participant metadata.
   */
  public function getParticipantMetadata(): ?string {
    return $this->participantMetadata;
  }

  /**
   * Set the participant metadata.
   *
   * @param string|null $participantMetadata
   *   The participant metadata.
   *
   * @return $this
   */
  public function setParticipantMetadata(?string $participantMetadata): static {
    $this->participantMetadata = $participantMetadata;
    return $this;
  }

  /**
   * Get the participant attributes.
   *
   * @return array|null
   *   The participant attributes.
   */
  public function getParticipantAttributes(): ?array {
    return $this->participantAttributes;
  }

  /**
   * Set the participant attributes.
   *
   * @param array|null $participantAttributes
   *   The participant attributes.
   *
   * @return $this
   */
  public function setParticipantAttributes(?array $participantAttributes): static {
    $this->participantAttributes = $participantAttributes;
    return $this;
  }

  /**
   * Get the destination country.
   *
   * @return string|null
   *   The destination country.
   */
  public function getDestinationCountry(): ?string {
    return $this->destinationCountry;
  }

  /**
   * Set the destination country.
   *
   * @param string|null $destinationCountry
   *   The destination country (ISO 3166-1 alpha-2).
   *
   * @return $this
   */
  public function setDestinationCountry(?string $destinationCountry): static {
    $this->destinationCountry = $destinationCountry;
    return $this;
  }

  /**
   * Return the options that are set, keyed by request field name.
   *
   * @return array
   *   The connector request fields.
   *
   * @throws \Exception
   *   When an agent dispatch is not an accepted form.
   */
  public function getData(): array {
    $data = $this->definedPropertiesToSnake();
    if (isset($data['agents'])) {
      $data['agents'] = RoomAgentDispatch::toProtoList($data['agents']);
    }
    return $data;
  }
}
