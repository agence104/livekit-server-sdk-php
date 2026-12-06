<?php

namespace Agence104\LiveKit;

/**
 * Defines the agent grant for the access token.
 */
class AgentGrant {

  /**
   * Permission to create/update/delete Cloud Agents.
   */
  protected ?bool $admin = NULL;

  /**
   * Permission to manage simulations and scenarios for evaluating agents.
   */
  protected ?bool $simulationAdmin = NULL;

  /**
   * Permission to manage the project's agent dispatch queue.
   */
  protected ?bool $dispatchAdmin = NULL;

  /**
   * AgentGrant class constructor.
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
   * Check if the admin permission is set.
   *
   * @return bool|null
   *   The admin permission value.
   */
  public function isAdmin(): ?bool {
    return $this->admin;
  }

  /**
   * Set the admin permission.
   *
   * @param bool $admin
   *   The admin permission value.
   *
   * @return $this
   */
  public function setAdmin(bool $admin = TRUE): self {
    $this->admin = $admin;
    return $this;
  }

  /**
   * Check if the simulation admin permission is set.
   *
   * @return bool|null
   *   The simulation admin permission value.
   */
  public function isSimulationAdmin(): ?bool {
    return $this->simulationAdmin;
  }

  /**
   * Set the simulation admin permission.
   *
   * @param bool $simulationAdmin
   *   The simulation admin permission value.
   *
   * @return $this
   */
  public function setSimulationAdmin(bool $simulationAdmin = TRUE): self {
    $this->simulationAdmin = $simulationAdmin;
    return $this;
  }

  /**
   * Check if the dispatch admin permission is set.
   *
   * @return bool|null
   *   The dispatch admin permission value.
   */
  public function isDispatchAdmin(): ?bool {
    return $this->dispatchAdmin;
  }

  /**
   * Set the dispatch admin permission.
   *
   * @param bool $dispatchAdmin
   *   The dispatch admin permission value.
   *
   * @return $this
   */
  public function setDispatchAdmin(bool $dispatchAdmin = TRUE): self {
    $this->dispatchAdmin = $dispatchAdmin;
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
