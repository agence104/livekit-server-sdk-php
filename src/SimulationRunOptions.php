<?php

namespace Agence104\LiveKit;

use Agence104\LiveKit\Traits\CaseConverter;
use Livekit\Scenario;
use Livekit\ScenarioGroup;
use Livekit\SimulationRun\CI;
use Livekit\SimulationRun\SamplingOptions;

/**
 * Defines the options for creating a simulation run.
 */
class SimulationRunOptions {
  use CaseConverter;

  /**
   * The project ID.
   */
  protected ?string $projectId = NULL;

  /**
   * The agent name to simulate.
   *
   * Optional: an empty name targets an agent without one (automatic
   * dispatch), and runs that set sipCallTo dial out instead.
   */
  protected ?string $agentName = NULL;

  /**
   * The number of simulations to run.
   *
   * Used to generate scenarios from the uploaded agent source when no inline
   * scenarios are provided.
   */
  protected ?int $numSimulations = NULL;

  /**
   * Region to run the simulation in.
   */
  protected ?string $region = NULL;

  /**
   * The name of the inline scenario group.
   *
   * Only used when scenarios are provided.
   */
  protected ?string $scenarioGroupName = NULL;

  /**
   * The ID of the inline scenario group.
   *
   * A SCNG_-prefixed ID that identifies the scenarios file independently of
   * its name. Only used when scenarios are provided.
   */
  protected ?string $scenarioGroupId = NULL;

  /**
   * Inline scenario configurations to run.
   *
   * When set, these scenarios are run as a scenario group. When unset, the
   * server generates numSimulations scenarios from the uploaded agent source.
   *
   * @var array<\Agence104\LiveKit\SimulationScenario|\Livekit\Scenario|array>|null
   */
  protected ?array $scenarios = NULL;

  /**
   * Maximum simulate jobs running in parallel for this run.
   *
   * Clamped to the project's concurrency quota; unset uses the server default.
   */
  protected ?int $concurrency = NULL;

  /**
   * Conversation mode for every job in this run.
   *
   * @see \Livekit\SimulationMode for values. Unset defaults to TEXT.
   */
  protected ?int $mode = NULL;

  /**
   * Add background noise to the simulated user's audio. AUDIO mode only.
   */
  protected ?bool $backgroundNoise = NULL;

  /**
   * Degrade the simulated user's audio like a low-quality microphone would.
   * AUDIO mode only.
   */
  protected ?bool $lowQualityMicrophone = NULL;

  /**
   * Apply packet loss to the simulated user's audio. AUDIO mode only.
   */
  protected ?bool $packetLoss = NULL;

  /**
   * The CI pipeline that started this run.
   *
   * Lets the dashboard link the run back to the CI job that produced it.
   */
  protected ?CI $ci = NULL;

  /**
   * Run each scenario several times, and the share of samples that must pass.
   *
   * Requires inline scenarios. Unset runs each scenario once and requires it
   * to pass.
   */
  protected ?SamplingOptions $sampling = NULL;

  /**
   * The number every job dials over SIP, instead of dispatching agentName.
   *
   * Calls are placed as CreateSIPParticipant would. AUDIO mode only.
   */
  protected ?string $sipCallTo = NULL;

  /**
   * The outbound trunk to dial sipCallTo through.
   *
   * Unset dials from sipNumber, which must then be a LiveKit phone number the
   * project owns.
   */
  protected ?string $sipTrunkId = NULL;

  /**
   * The number to dial sipCallTo from.
   *
   * Must be a LiveKit phone number the project owns when no sipTrunkId is
   * set.
   */
  protected ?string $sipNumber = NULL;

  /**
   * The named deployment of agentName to dispatch to.
   *
   * Unset dispatches to the production deployment.
   */
  protected ?string $deployment = NULL;

  /**
   * The model the simulated caller (the persona) runs on.
   *
   * Unset uses the server default.
   */
  protected ?string $personaModel = NULL;

  /**
   * SimulationRunOptions class constructor.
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
    // The nested messages also accept plain arrays, with snake_case or
    // camelCase keys.
    if ($property === 'ci' && is_array($value)) {
      return new CI($this->toSnakeKeys($value));
    }
    if ($property === 'sampling' && is_array($value)) {
      return new SamplingOptions($this->toSnakeKeys($value));
    }
    return $value;
  }

  /**
   * Get the project ID.
   *
   * @return string|null
   *   The project ID.
   */
  public function getProjectId(): ?string {
    return $this->projectId;
  }

  /**
   * Set the project ID.
   *
   * @param string|null $projectId
   *   The project ID.
   *
   * @return $this
   */
  public function setProjectId(?string $projectId): self {
    $this->projectId = $projectId;
    return $this;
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
   *   The agent name. Leave unset for an agent without a name, or for runs
   *   that dial out with sipCallTo.
   *
   * @return $this
   */
  public function setAgentName(?string $agentName): self {
    $this->agentName = $agentName;
    return $this;
  }

  /**
   * Get the number of simulations.
   *
   * @return int|null
   *   The number of simulations.
   */
  public function getNumSimulations(): ?int {
    return $this->numSimulations;
  }

  /**
   * Set the number of simulations.
   *
   * @param int|null $numSimulations
   *   The number of simulations.
   *
   * @return $this
   */
  public function setNumSimulations(?int $numSimulations): self {
    $this->numSimulations = $numSimulations;
    return $this;
  }

  /**
   * Get the region.
   *
   * @return string|null
   *   The region.
   */
  public function getRegion(): ?string {
    return $this->region;
  }

  /**
   * Set the region.
   *
   * @param string|null $region
   *   The region.
   *
   * @return $this
   */
  public function setRegion(?string $region): self {
    $this->region = $region;
    return $this;
  }

  /**
   * Get the scenario group name.
   *
   * @return string|null
   *   The scenario group name.
   */
  public function getScenarioGroupName(): ?string {
    return $this->scenarioGroupName;
  }

  /**
   * Set the scenario group name.
   *
   * @param string|null $scenarioGroupName
   *   The scenario group name. Only used when scenarios are provided.
   *
   * @return $this
   */
  public function setScenarioGroupName(?string $scenarioGroupName): self {
    $this->scenarioGroupName = $scenarioGroupName;
    return $this;
  }

  /**
   * Get the scenario group ID.
   *
   * @return string|null
   *   The SCNG_-prefixed scenario group ID.
   */
  public function getScenarioGroupId(): ?string {
    return $this->scenarioGroupId;
  }

  /**
   * Set the scenario group ID.
   *
   * @param string|null $scenarioGroupId
   *   The SCNG_-prefixed ID of the scenarios file. Only used when scenarios
   *   are provided.
   *
   * @return $this
   */
  public function setScenarioGroupId(?string $scenarioGroupId): self {
    $this->scenarioGroupId = $scenarioGroupId;
    return $this;
  }

  /**
   * Get the scenarios.
   *
   * @return \Agence104\LiveKit\SimulationScenario[]|null
   *   The scenarios.
   */
  public function getScenarios(): ?array {
    return $this->scenarios;
  }

  /**
   * Set the scenarios.
   *
   * @param array<\Agence104\LiveKit\SimulationScenario|\Livekit\Scenario|array>|null $scenarios
   *   The scenarios to run as an inline scenario group: SDK objects, property
   *   arrays, or \Livekit\Scenario messages such as the one
   *   createScenarioFromSession() returns.
   *
   * @return $this
   */
  public function setScenarios(?array $scenarios): self {
    $this->scenarios = $scenarios;
    return $this;
  }

  /**
   * Get the concurrency.
   *
   * @return int|null
   *   The concurrency.
   */
  public function getConcurrency(): ?int {
    return $this->concurrency;
  }

  /**
   * Set the concurrency.
   *
   * @param int|null $concurrency
   *   Maximum simulate jobs running in parallel for this run. Clamped to the
   *   project's concurrency quota; NULL uses the server default.
   *
   * @return $this
   */
  public function setConcurrency(?int $concurrency): self {
    $this->concurrency = $concurrency;
    return $this;
  }

  /**
   * Get the simulation mode.
   *
   * @return int|null
   *   The simulation mode.
   */
  public function getMode(): ?int {
    return $this->mode;
  }

  /**
   * Set the simulation mode.
   *
   * @param int|null $mode
   *   The conversation mode for every job in this run.
   *   @see \Livekit\SimulationMode for values. NULL defaults to TEXT.
   *
   * @return $this
   */
  public function setMode(?int $mode): self {
    $this->mode = $mode;
    return $this;
  }

  /**
   * Get the background noise flag.
   *
   * @return bool|null
   *   The background noise flag.
   */
  public function getBackgroundNoise(): ?bool {
    return $this->backgroundNoise;
  }

  /**
   * Set the background noise flag.
   *
   * @param bool|null $backgroundNoise
   *   Whether to add background noise to the simulated user's audio.
   *   AUDIO mode only.
   *
   * @return $this
   */
  public function setBackgroundNoise(?bool $backgroundNoise): self {
    $this->backgroundNoise = $backgroundNoise;
    return $this;
  }

  /**
   * Get the low-quality microphone flag.
   *
   * @return bool|null
   *   The low-quality microphone flag.
   */
  public function getLowQualityMicrophone(): ?bool {
    return $this->lowQualityMicrophone;
  }

  /**
   * Set the low-quality microphone flag.
   *
   * @param bool|null $lowQualityMicrophone
   *   Whether to degrade the simulated user's audio like a low-quality
   *   microphone would. AUDIO mode only.
   *
   * @return $this
   */
  public function setLowQualityMicrophone(?bool $lowQualityMicrophone): self {
    $this->lowQualityMicrophone = $lowQualityMicrophone;
    return $this;
  }

  /**
   * Get the packet loss flag.
   *
   * @return bool|null
   *   The packet loss flag.
   */
  public function getPacketLoss(): ?bool {
    return $this->packetLoss;
  }

  /**
   * Set the packet loss flag.
   *
   * @param bool|null $packetLoss
   *   Whether to apply packet loss to the simulated user's audio.
   *   AUDIO mode only.
   *
   * @return $this
   */
  public function setPacketLoss(?bool $packetLoss): self {
    $this->packetLoss = $packetLoss;
    return $this;
  }

  /**
   * Get the CI pipeline details.
   *
   * @return \Livekit\SimulationRun\CI|null
   *   The CI pipeline details.
   */
  public function getCi(): ?CI {
    return $this->ci;
  }

  /**
   * Set the CI pipeline details.
   *
   * @param \Livekit\SimulationRun\CI|null $ci
   *   The pipeline that started this run: provider, commit SHA, ref, pull
   *   request, run URL and actor.
   *
   * @return $this
   */
  public function setCi(?CI $ci): self {
    $this->ci = $ci;
    return $this;
  }

  /**
   * Get the sampling configuration.
   *
   * @return \Livekit\SimulationRun\SamplingOptions|null
   *   The sampling configuration.
   */
  public function getSampling(): ?SamplingOptions {
    return $this->sampling;
  }

  /**
   * Set the sampling configuration.
   *
   * @param \Livekit\SimulationRun\SamplingOptions|null $sampling
   *   The number of samples per scenario, greater than 1, and the share of
   *   samples, from 0 to 1, that must pass for the scenario to pass. Requires
   *   inline scenarios.
   *
   * @return $this
   */
  public function setSampling(?SamplingOptions $sampling): self {
    $this->sampling = $sampling;
    return $this;
  }

  /**
   * Get the number to dial over sip.
   *
   * @return string|null
   *   The number to dial over SIP.
   */
  public function getSipCallTo(): ?string {
    return $this->sipCallTo;
  }

  /**
   * Set the number to dial over sip.
   *
   * @param string|null $sipCallTo
   *   The number to dial over SIP.
   *
   * @return $this
   */
  public function setSipCallTo(?string $sipCallTo): self {
    $this->sipCallTo = $sipCallTo;
    return $this;
  }

  /**
   * Get the outbound sip trunk id.
   *
   * @return string|null
   *   The outbound SIP trunk ID.
   */
  public function getSipTrunkId(): ?string {
    return $this->sipTrunkId;
  }

  /**
   * Set the outbound sip trunk id.
   *
   * @param string|null $sipTrunkId
   *   The outbound SIP trunk ID.
   *
   * @return $this
   */
  public function setSipTrunkId(?string $sipTrunkId): self {
    $this->sipTrunkId = $sipTrunkId;
    return $this;
  }

  /**
   * Get the number to dial from.
   *
   * @return string|null
   *   The number to dial from.
   */
  public function getSipNumber(): ?string {
    return $this->sipNumber;
  }

  /**
   * Set the number to dial from.
   *
   * @param string|null $sipNumber
   *   The number to dial from.
   *
   * @return $this
   */
  public function setSipNumber(?string $sipNumber): self {
    $this->sipNumber = $sipNumber;
    return $this;
  }

  /**
   * Get the deployment name.
   *
   * @return string|null
   *   The deployment name.
   */
  public function getDeployment(): ?string {
    return $this->deployment;
  }

  /**
   * Set the deployment name.
   *
   * @param string|null $deployment
   *   The deployment name.
   *
   * @return $this
   */
  public function setDeployment(?string $deployment): self {
    $this->deployment = $deployment;
    return $this;
  }

  /**
   * Get the persona model.
   *
   * @return string|null
   *   The persona model.
   */
  public function getPersonaModel(): ?string {
    return $this->personaModel;
  }

  /**
   * Set the persona model.
   *
   * @param string|null $personaModel
   *   The persona model.
   *
   * @return $this
   */
  public function setPersonaModel(?string $personaModel): self {
    $this->personaModel = $personaModel;
    return $this;
  }

  /**
   * Build the request parameters for a SimulationRun create request.
   *
   * @return array
   *   The request parameters in snake_case format, ready to be passed to
   *   \Livekit\SimulationRun\Create\Request.
   *
   * @throws \Exception
   */
  public function getData(): array {
    if ($this->projectId === NULL || $this->projectId === '') {
      throw new \Exception('The project ID is required.');
    }
    if (empty($this->scenarios) && !$this->numSimulations) {
      throw new \Exception('The number of simulations is required when no scenarios are provided.');
    }
    if ($this->sampling !== NULL && empty($this->scenarios)) {
      throw new \Exception('Sampling requires inline scenarios.');
    }

    $data = [
      'project_id' => $this->projectId,
    ];

    if ($this->agentName !== NULL && $this->agentName !== '') {
      $data['agent_name'] = $this->agentName;
    }
    if ($this->numSimulations !== NULL) {
      $data['num_simulations'] = $this->numSimulations;
    }
    if ($this->region !== NULL) {
      $data['region'] = $this->region;
    }
    if (!empty($this->scenarios)) {
      $groupParams = [
        'scenarios' => array_map(function ($scenario) {
          if ($scenario instanceof Scenario) {
            return $scenario;
          }
          return $scenario instanceof SimulationScenario
            ? $scenario->toProto()
            : (new SimulationScenario($scenario))->toProto();
        }, $this->scenarios),
      ];
      if ($this->scenarioGroupName !== NULL) {
        $groupParams['name'] = $this->scenarioGroupName;
      }
      if ($this->scenarioGroupId !== NULL) {
        $groupParams['id'] = $this->scenarioGroupId;
      }
      $data['scenario_group'] = new ScenarioGroup($groupParams);
    }
    if ($this->concurrency !== NULL) {
      $data['concurrency'] = $this->concurrency;
    }
    if ($this->mode !== NULL) {
      $data['mode'] = $this->mode;
    }
    if ($this->backgroundNoise !== NULL) {
      $data['background_noise'] = $this->backgroundNoise;
    }
    if ($this->lowQualityMicrophone !== NULL) {
      $data['low_quality_microphone'] = $this->lowQualityMicrophone;
    }
    if ($this->packetLoss !== NULL) {
      $data['packet_loss'] = $this->packetLoss;
    }
    if ($this->ci !== NULL) {
      $data['ci'] = $this->ci;
    }
    if ($this->sampling !== NULL) {
      $data['sampling'] = $this->sampling;
    }
    if ($this->sipCallTo !== NULL) {
      $data['sip_call_to'] = $this->sipCallTo;
    }
    if ($this->sipTrunkId !== NULL) {
      $data['sip_trunk_id'] = $this->sipTrunkId;
    }
    if ($this->sipNumber !== NULL) {
      $data['sip_number'] = $this->sipNumber;
    }
    if ($this->deployment !== NULL) {
      $data['deployment'] = $this->deployment;
    }
    if ($this->personaModel !== NULL) {
      $data['persona_model'] = $this->personaModel;
    }

    return $data;
  }

}
