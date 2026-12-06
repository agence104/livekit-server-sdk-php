<?php

namespace Agence104\LiveKit;

use Agence104\LiveKit\Traits\TimestampConverter;
use Google\Protobuf\Timestamp;
use Livekit\AgentSimulationClient as LKAgentSimulationClient;
use Livekit\Scenario;
use Livekit\SimulationRun;
use Psr\Http\Client\ClientInterface;

/**
 * Defines the Agent Simulation service client.
 *
 * Provides APIs to create and manage agent simulation runs on LiveKit Cloud.
 */
class AgentSimulationServiceClient extends BaseServiceClient {
  use TimestampConverter;

  /**
   * The Twirp RPC adapter for client implementation.
   */
  protected LKAgentSimulationClient $rpc;

  /**
   * The LiveKit Cloud API, which serves agent simulations.
   */
  public const CLOUD_API_URL = 'https://cloud-api.livekit.io';

  /**
   * AgentSimulationServiceClient class constructor.
   *
   * Agent simulations are served by the LiveKit Cloud API, not by the project
   * URL. A LiveKit Cloud project URL such as https://my-project.livekit.cloud
   * therefore maps to https://cloud-api.livekit.io, as does no host at all.
   * Any other host is used as given.
   *
   * @param string|null $host
   *   Optional, the project URL or API host. Defaults to LIVEKIT_URL, then to
   *   the LiveKit Cloud API.
   * @param string|null $apiKey
   *   Optional, the API key. Defaults to LIVEKIT_API_KEY.
   * @param string|null $apiSecret
   *   Optional, the API secret. Defaults to LIVEKIT_API_SECRET.
   * @param \Psr\Http\Client\ClientInterface|null $httpClient
   *   Optional, the PSR-18 HTTP client to send requests with.
   *
   * @throws \Exception
   *   When the API key or secret is missing.
   */
  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL, ?ClientInterface $httpClient = NULL) {
    parent::__construct($host ?? (getenv('LIVEKIT_URL') ?: self::CLOUD_API_URL), $apiKey, $apiSecret, $httpClient);
    $this->host = $this->simulationHost($this->host);
    $this->rpc = new LKAgentSimulationClient($this->host, $this->httpClient);
  }

  /**
   * Maps a LiveKit Cloud project URL to the Cloud API host.
   *
   * @param string $host
   *   The HTTP(S) host given to the client.
   *
   * @return string
   *   The host simulation requests are sent to.
   */
  protected function simulationHost(string $host): string {
    $hostname = parse_url($host, PHP_URL_HOST);
    if (is_string($hostname) && preg_match('/^[^.]+\.livekit\.cloud$/i', $hostname)) {
      return self::CLOUD_API_URL;
    }
    return $host;
  }

  /**
   * Create a simulation run.
   *
   * The response contains a presigned POST request to upload the agent source
   * archive. Once uploaded, call confirmSimulationSourceUpload() to start the
   * run.
   *
   * @param \Agence104\LiveKit\SimulationRunOptions $options
   *   The simulation run options.
   *
   * @return \Livekit\SimulationRun\Create\Response
   *   The response containing the simulation run ID and the presigned POST
   *   request for the source upload.
   *
   * @throws \Exception
   */
  public function createSimulationRun(SimulationRunOptions $options): SimulationRun\Create\Response {
    return $this->rpc->CreateSimulationRun(
      $this->agentSimulationAuthHeader(),
      new SimulationRun\Create\Request($options->getData())
    );
  }

  /**
   * Confirm that the agent source has been uploaded.
   *
   * @param string $projectId
   *   The project ID.
   * @param string $simulationRunId
   *   The simulation run ID.
   * @param string $codeEntrypoint
   *   Optional, the entrypoint file of the uploaded agent source.
   *
   * @return \Livekit\SimulationRun\ConfirmSourceUpload\Response
   *   The response confirming the upload.
   */
  public function confirmSimulationSourceUpload(
    string $projectId,
    string $simulationRunId,
    string $codeEntrypoint = ''
  ): SimulationRun\ConfirmSourceUpload\Response {
    return $this->rpc->ConfirmSimulationSourceUpload(
      $this->agentSimulationAuthHeader(),
      new SimulationRun\ConfirmSourceUpload\Request([
        'project_id' => $projectId,
        'simulation_run_id' => $simulationRunId,
        'code_entrypoint' => $codeEntrypoint,
      ])
    );
  }

  /**
   * Get a simulation run by ID.
   *
   * @param string $projectId
   *   The project ID.
   * @param string $simulationRunId
   *   The simulation run ID.
   *
   * @return \Livekit\SimulationRun\Get\Response
   *   The response containing the simulation run.
   */
  public function getSimulationRun(
    string $projectId,
    string $simulationRunId
  ): SimulationRun\Get\Response {
    return $this->rpc->GetSimulationRun(
      $this->agentSimulationAuthHeader(),
      new SimulationRun\Get\Request([
        'project_id' => $projectId,
        'simulation_run_id' => $simulationRunId,
      ])
    );
  }

  /**
   * List simulation runs.
   *
   * @param string $projectId
   *   The project ID.
   * @param int|null $status
   *   Optional, filter by run status.
   *   @see \Livekit\SimulationRun\Status for values.
   * @param string $pageToken
   *   Optional, pagination token from a previous response's next_page_token.
   * @param \Google\Protobuf\Timestamp|\DateTimeInterface|int|null $startTime
   *   Optional, only runs created at or after this time. Accepts Unix
   *   seconds, a DateTime object or a Timestamp message.
   * @param \Google\Protobuf\Timestamp|\DateTimeInterface|int|null $endTime
   *   Optional, only runs created before this time. Same forms as $startTime.
   * @param string|null $agentName
   *   Optional, exact agent name to filter by. NULL lists every agent; an
   *   empty string matches runs whose agent name is empty.
   * @param int|null $mode
   *   Optional, filter by simulation mode. TEXT also matches runs stored
   *   without a mode.
   *   @see \Livekit\SimulationMode for values.
   *
   * @return \Livekit\SimulationRun\PBList\Response
   *   The response containing the simulation runs.
   */
  public function listSimulationRuns(
    string $projectId,
    ?int $status = NULL,
    string $pageToken = '',
    Timestamp|\DateTimeInterface|int|null $startTime = NULL,
    Timestamp|\DateTimeInterface|int|null $endTime = NULL,
    ?string $agentName = NULL,
    ?int $mode = NULL
  ): SimulationRun\PBList\Response {
    $params = [
      'project_id' => $projectId,
    ];
    if ($status !== NULL) {
      $params['status'] = $status;
    }
    $params = $this->withPageToken($params, $pageToken);
    if ($startTime !== NULL) {
      $params['start_time'] = $this->toTimestamp($startTime);
    }
    if ($endTime !== NULL) {
      $params['end_time'] = $this->toTimestamp($endTime);
    }
    if ($agentName !== NULL) {
      $params['agent_name'] = $agentName;
    }
    if ($mode !== NULL) {
      $params['mode'] = $mode;
    }
    return $this->rpc->ListSimulationRuns(
      $this->agentSimulationAuthHeader(),
      new SimulationRun\PBList\Request($params)
    );
  }

  /**
   * Count simulation runs, bucketed by creation time.
   *
   * Counts the runs listSimulationRuns() would return over the same window,
   * grouped into time buckets instead of paginated. Both bounds are required.
   * The response holds only the buckets containing at least one run, in
   * ascending order, plus the bucket width the server chose so callers can
   * zero-fill the gaps.
   *
   * @param string $projectId
   *   The project ID.
   * @param \Google\Protobuf\Timestamp|\DateTimeInterface|int $startTime
   *   Start of the window, inclusive. Accepts Unix seconds, a DateTime
   *   object or a Timestamp message.
   * @param \Google\Protobuf\Timestamp|\DateTimeInterface|int $endTime
   *   End of the window, exclusive. Same forms as $startTime.
   * @param int|null $status
   *   Optional, filter by run status.
   *   @see \Livekit\SimulationRun\Status for values.
   * @param string|null $agentName
   *   Optional, exact agent name to filter by. NULL counts every agent; an
   *   empty string matches runs whose agent name is empty.
   * @param int|null $mode
   *   Optional, filter by simulation mode. TEXT also matches runs stored
   *   without a mode.
   *   @see \Livekit\SimulationMode for values.
   *
   * @return \Livekit\SimulationRun\Counts\Response
   *   The response containing the per-bucket counts and the bucket interval.
   */
  public function countSimulationRuns(
    string $projectId,
    Timestamp|\DateTimeInterface|int $startTime,
    Timestamp|\DateTimeInterface|int $endTime,
    ?int $status = NULL,
    ?string $agentName = NULL,
    ?int $mode = NULL
  ): SimulationRun\Counts\Response {
    $params = [
      'project_id' => $projectId,
      'start_time' => $this->toTimestamp($startTime),
      'end_time' => $this->toTimestamp($endTime),
    ];
    if ($status !== NULL) {
      $params['status'] = $status;
    }
    if ($agentName !== NULL) {
      $params['agent_name'] = $agentName;
    }
    if ($mode !== NULL) {
      $params['mode'] = $mode;
    }
    return $this->rpc->CountSimulationRuns(
      $this->agentSimulationAuthHeader(),
      new SimulationRun\Counts\Request($params)
    );
  }

  /**
   * Cancel a simulation run.
   *
   * @param string $projectId
   *   The project ID.
   * @param string $simulationRunId
   *   The simulation run ID to cancel.
   *
   * @return \Livekit\SimulationRun\Cancel\Response
   *   The response confirming the cancellation.
   */
  public function cancelSimulationRun(
    string $projectId,
    string $simulationRunId
  ): SimulationRun\Cancel\Response {
    return $this->rpc->CancelSimulationRun(
      $this->agentSimulationAuthHeader(),
      new SimulationRun\Cancel\Request([
        'project_id' => $projectId,
        'simulation_run_id' => $simulationRunId,
      ])
    );
  }

  /**
   * Create a scenario from a past agent session.
   *
   * The returned scenario is not stored server-side; add it to a
   * scenarios.yaml file or pass it inline when creating a simulation run.
   *
   * @param string $projectId
   *   The project ID.
   * @param string $roomId
   *   The room ID of the session to create the scenario from.
   * @param string $region
   *   Optional, the region the session ran in.
   *
   * @return \Livekit\Scenario\CreateFromSession\Response
   *   The response containing the created scenario.
   */
  public function createScenarioFromSession(
    string $projectId,
    string $roomId,
    string $region = ''
  ): Scenario\CreateFromSession\Response {
    return $this->rpc->CreateScenarioFromSession(
      $this->agentSimulationAuthHeader(),
      new Scenario\CreateFromSession\Request([
        'project_id' => $projectId,
        'room_id' => $roomId,
        'region' => $region,
      ])
    );
  }

  /**
   * Generates the auth header for agent simulation operations.
   *
   * @return array
   *   The authorization context.
   */
  private function agentSimulationAuthHeader(): array {
    $agentGrant = (new AgentGrant())->setSimulationAdmin();
    return $this->authHeader(agentGrant: $agentGrant);
  }

}
