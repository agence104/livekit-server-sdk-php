<?php

namespace Agence104\LiveKit;

use Agence104\LiveKit\Traits\CaseConverter;
use Livekit\Scenario;

/**
 * Defines an inline scenario for a simulation run.
 *
 * Mirrors one entry in a scenarios.yaml file. Scenarios are no longer stored
 * server-side; they are submitted inline as part of a scenario group when
 * creating a simulation run.
 */
class SimulationScenario {
  use CaseConverter;

  /**
   * The scenario label.
   */
  protected ?string $label = NULL;

  /**
   * The instructions for the scenario.
   */
  protected ?string $instructions = NULL;

  /**
   * What the agent is expected to do.
   */
  protected ?string $agentExpectations = NULL;

  /**
   * Tags surfaced to the agent under test as SimulationContext scenario tags.
   *
   * @var array<string, string>|null
   */
  protected ?array $tags = NULL;

  /**
   * Arbitrary JSON-encoded object, surfaced to the agent under test as
   * SimulationContext userdata (e.g. inputs and benchmark target state).
   */
  protected ?string $userdata = NULL;

  /**
   * The scenario ID.
   *
   * A SCN_-prefixed ID that stays the same when the label, instructions or
   * expectations are edited, so runs of the same scenario can be compared
   * over time.
   */
  protected ?string $id = NULL;

  /**
   * SimulationScenario class constructor.
   *
   * @param array $properties
   *   A list of properties with values to assign upon initializing the class.
   */
  public function __construct(array $properties = []) {
    $this->assignProperties($properties);
  }

  /**
   * Get the label.
   *
   * @return string|null
   *   The label.
   */
  public function getLabel(): ?string {
    return $this->label;
  }

  /**
   * Set the label.
   *
   * @param string|null $label
   *   The label.
   *
   * @return $this
   */
  public function setLabel(?string $label): self {
    $this->label = $label;
    return $this;
  }

  /**
   * Get the instructions.
   *
   * @return string|null
   *   The instructions.
   */
  public function getInstructions(): ?string {
    return $this->instructions;
  }

  /**
   * Set the instructions.
   *
   * @param string|null $instructions
   *   The instructions.
   *
   * @return $this
   */
  public function setInstructions(?string $instructions): self {
    $this->instructions = $instructions;
    return $this;
  }

  /**
   * Get the agent expectations.
   *
   * @return string|null
   *   The agent expectations.
   */
  public function getAgentExpectations(): ?string {
    return $this->agentExpectations;
  }

  /**
   * Set the agent expectations.
   *
   * @param string|null $agentExpectations
   *   The agent expectations.
   *
   * @return $this
   */
  public function setAgentExpectations(?string $agentExpectations): self {
    $this->agentExpectations = $agentExpectations;
    return $this;
  }

  /**
   * Get the tags.
   *
   * @return array<string, string>|null
   *   The tags as key-value pairs.
   */
  public function getTags(): ?array {
    return $this->tags;
  }

  /**
   * Set the tags.
   *
   * @param array<string, string>|null $tags
   *   The tags as key-value pairs, surfaced to the agent under test as
   *   SimulationContext scenario tags. Keys are kept as given.
   *
   * @return $this
   */
  public function setTags(?array $tags): self {
    $this->tags = $tags;
    return $this;
  }

  /**
   * Get the userdata.
   *
   * @return string|null
   *   The JSON-encoded userdata.
   */
  public function getUserdata(): ?string {
    return $this->userdata;
  }

  /**
   * Set the userdata.
   *
   * @param string|null $userdata
   *   An arbitrary JSON-encoded object, surfaced to the agent under test as
   *   SimulationContext userdata.
   *
   * @return $this
   */
  public function setUserdata(?string $userdata): self {
    $this->userdata = $userdata;
    return $this;
  }

  /**
   * Get the scenario ID.
   *
   * @return string|null
   *   The SCN_-prefixed scenario ID.
   */
  public function getId(): ?string {
    return $this->id;
  }

  /**
   * Set the scenario ID.
   *
   * @param string|null $id
   *   The SCN_-prefixed scenario ID, stable across edits to the scenario.
   *
   * @return $this
   */
  public function setId(?string $id): self {
    $this->id = $id;
    return $this;
  }

  /**
   * Build the protobuf Scenario message from this scenario.
   *
   * @return \Livekit\Scenario
   *   The protobuf Scenario message.
   */
  public function toProto(): Scenario {
    return new Scenario($this->getData());
  }

  /**
   * Return the object properties which have been defined as an array.
   *
   * @return array
   *   The object properties in snake_case format.
   */
  public function getData(): array {
    return $this->definedPropertiesToSnake();
  }

}
