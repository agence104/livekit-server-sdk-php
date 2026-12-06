<?php

namespace Agence104\LiveKit;

use Agence104\LiveKit\Traits\CaseConverter;
use Livekit\JobRestartPolicy;
use Livekit\RoomAgentDispatch as LKRoomAgentDispatch;

/**
 * Defines the room agent dispatch configuration.
 */
class RoomAgentDispatch {
  use CaseConverter;

  /**
   * The name of the agent to dispatch.
   */
  protected ?string $agentName = NULL;

  /**
   * Metadata to pass to the agent.
   */
  protected ?string $metadata = NULL;

  /**
   * When to restart the agent job. LiveKit Cloud only.
   *
   * @see \Livekit\JobRestartPolicy for values.
   */
  protected ?int $restartPolicy = NULL;

  /**
   * The agent deployment to dispatch to.
   */
  protected ?string $deployment = NULL;

  /**
   * Attributes to pass to the agent.
   *
   * @var array<string, string>|null
   */
  protected ?array $attributes = NULL;

  /**
   * The agent thread (an AT_ ID) the dispatched job's call reads and writes.
   *
   * Unset means the call keeps no durable thread.
   */
  protected ?string $threadId = NULL;

  /**
   * RoomAgentDispatch class constructor.
   *
   * @param array $properties
   *   A list of properties with values to assign upon initializing the class.
   *   Keys may be camelCase or snake_case; attribute keys are kept as given.
   *   The restart policy may be a \Livekit\JobRestartPolicy value or its
   *   name (e.g. "JRP_NEVER"), as other SDKs write it in tokens.
   *
   * @throws \Exception
   *   When the restart policy is not a known \Livekit\JobRestartPolicy name.
   */
  public function __construct(array $properties = []) {
    $this->assignProperties($properties);
  }

  /**
   * Build a dispatch from any of the forms the SDK accepts.
   *
   * @param \Agence104\LiveKit\RoomAgentDispatch|\Livekit\RoomAgentDispatch|object|array $agent
   *   An SDK dispatch, a protobuf dispatch message, an object exposing
   *   getData(), or an array with camelCase or snake_case keys.
   *
   * @return \Agence104\LiveKit\RoomAgentDispatch
   *   The SDK dispatch.
   *
   * @throws \Exception
   *   When the entry is none of the accepted forms, or its restart policy is
   *   not a known \Livekit\JobRestartPolicy name.
   */
  public static function from(object|array $agent): self {
    if ($agent instanceof self) {
      return $agent;
    }
    if (is_array($agent)) {
      return new self($agent);
    }
    // Protobuf messages expose their fields through getters, not public
    // properties, so map them explicitly. Proto3 defaults ('', 0, an empty
    // map) stand for unset; JRP_ON_FAILURE is 0, the proto default.
    if ($agent instanceof LKRoomAgentDispatch) {
      $dispatch = new self();
      if ($agent->getAgentName() !== '') {
        $dispatch->setAgentName($agent->getAgentName());
      }
      if ($agent->getMetadata() !== '') {
        $dispatch->setMetadata($agent->getMetadata());
      }
      if ($agent->getRestartPolicy() !== 0) {
        $dispatch->setRestartPolicy($agent->getRestartPolicy());
      }
      if ($agent->getDeployment() !== '') {
        $dispatch->setDeployment($agent->getDeployment());
      }
      if (count($agent->getAttributes()) > 0) {
        $dispatch->setAttributes(iterator_to_array($agent->getAttributes()));
      }
      if ($agent->getThreadId() !== '') {
        $dispatch->setThreadId($agent->getThreadId());
      }
      return $dispatch;
    }
    // Custom wrapper objects, as accepted since 1.x.
    if (method_exists($agent, 'getData')) {
      return new self($agent->getData());
    }
    throw new \Exception('Unsupported agent dispatch of type ' . get_class($agent) . '.');
  }

  /**
   * Convert dispatch entries to protobuf messages for a request.
   *
   * @param array $agents
   *   Entries in any form accepted by from().
   *
   * @return \Livekit\RoomAgentDispatch[]
   *   The protobuf dispatch messages.
   *
   * @throws \Exception
   *   When an entry is not an accepted form.
   */
  public static function toProtoList(array $agents): array {
    return array_map(
      fn($agent) => $agent instanceof LKRoomAgentDispatch ? $agent : self::from($agent)->toProto(),
      $agents
    );
  }

  /**
   * Convert the dispatch to its protobuf message.
   *
   * @return \Livekit\RoomAgentDispatch
   *   The protobuf dispatch message.
   */
  public function toProto(): LKRoomAgentDispatch {
    return new LKRoomAgentDispatch($this->toSnakeKeys($this->getData()));
  }

  /**
   * {@inheritdoc}
   */
  protected function convertPropertyValue(string $property, mixed $value): mixed {
    // protojson writes enums by name, so tokens signed by other SDKs carry
    // e.g. "JRP_NEVER" rather than its number.
    if ($property === 'restartPolicy' && is_string($value)) {
      if (ctype_digit($value)) {
        return (int) $value;
      }
      try {
        return JobRestartPolicy::value($value);
      }
      catch (\UnexpectedValueException $e) {
        throw new \Exception("Unknown agent restart policy \"$value\".");
      }
    }
    return $value;
  }

  /**
   * Get the agent name.
   *
   * @return string|null
   *   The agent name.
   */
  public function getAgentName(): ?string {
    return $this->agentName;
  }

  /**
   * Set the agent name.
   *
   * @param string|null $agentName
   *   The agent name.
   *
   * @return $this
   */
  public function setAgentName(?string $agentName): self {
    $this->agentName = $agentName;
    return $this;
  }

  /**
   * Get the metadata.
   *
   * @return string|null
   *   The metadata.
   */
  public function getMetadata(): ?string {
    return $this->metadata;
  }

  /**
   * Set the metadata.
   *
   * @param string|null $metadata
   *   The metadata.
   *
   * @return $this
   */
  public function setMetadata(?string $metadata): self {
    $this->metadata = $metadata;
    return $this;
  }

  /**
   * Get the job restart policy.
   *
   * @return int|null
   *   The restart policy.
   *   @see \Livekit\JobRestartPolicy for values.
   */
  public function getRestartPolicy(): ?int {
    return $this->restartPolicy;
  }

  /**
   * Set the job restart policy.
   *
   * @param int|null $restartPolicy
   *   The restart policy. LiveKit Cloud only.
   *   @see \Livekit\JobRestartPolicy for values.
   *
   * @return $this
   */
  public function setRestartPolicy(?int $restartPolicy): self {
    $this->restartPolicy = $restartPolicy;
    return $this;
  }

  /**
   * Get the deployment.
   *
   * @return string|null
   *   The agent deployment to dispatch to.
   */
  public function getDeployment(): ?string {
    return $this->deployment;
  }

  /**
   * Set the deployment.
   *
   * @param string|null $deployment
   *   The agent deployment to dispatch to.
   *
   * @return $this
   */
  public function setDeployment(?string $deployment): self {
    $this->deployment = $deployment;
    return $this;
  }

  /**
   * Get the attributes.
   *
   * @return array<string, string>|null
   *   The attributes to pass to the agent.
   */
  public function getAttributes(): ?array {
    return $this->attributes;
  }

  /**
   * Set the attributes.
   *
   * @param array<string, string>|null $attributes
   *   The attributes to pass to the agent.
   *
   * @return $this
   */
  public function setAttributes(?array $attributes): self {
    $this->attributes = $attributes;
    return $this;
  }

  /**
   * Get the thread ID.
   *
   * @return string|null
   *   The agent thread (an AT_ ID) the dispatched job's call uses.
   */
  public function getThreadId(): ?string {
    return $this->threadId;
  }

  /**
   * Set the thread ID.
   *
   * @param string|null $threadId
   *   The agent thread (an AT_ ID) the dispatched job's call reads and writes.
   *
   * @return $this
   */
  public function setThreadId(?string $threadId): self {
    $this->threadId = $threadId;
    return $this;
  }

  /**
   * Return the object properties which have been defined as an array.
   *
   * @return array
   *   The object properties.
   */
  public function getData(): array {
    $data = array_filter(
      get_object_vars($this),
      function ($v) {
        return !is_null($v);
      }
    );
    // An empty attribute map is the same as none on the wire, and would
    // encode as a JSON list rather than an object in the roomConfig claim.
    if (isset($data['attributes']) && $data['attributes'] === []) {
      unset($data['attributes']);
    }
    return $data;
  }

}
