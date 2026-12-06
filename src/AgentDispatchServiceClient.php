<?php

namespace Agence104\LiveKit;

use Livekit\AgentDispatch;
use Livekit\AgentDispatchServiceClient as LKAgentDispatchServiceClient;
use Livekit\CreateAgentDispatchRequest;
use Livekit\DeleteAgentDispatchRequest;
use Livekit\ListAgentDispatchRequest;
use Livekit\ListAgentDispatchResponse;
use Psr\Http\Client\ClientInterface;

/**
 * Define the AgentDispatch service client.
 */
class AgentDispatchServiceClient extends BaseServiceClient {

  /**
   * The Twirp RPC adapter for client implementation.
   */
  protected LKAgentDispatchServiceClient $rpc;

  /**
   * {@inheritdoc}
   */
  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL, ?ClientInterface $httpClient = NULL) {
    parent::__construct($host, $apiKey, $apiSecret, $httpClient);
    $this->rpc = new LKAgentDispatchServiceClient($this->host, $this->httpClient);
  }

  /**
   * Create an agent dispatch.
   *
   * @param string $agentName
   *   The name of the agent to dispatch.
   * @param string $roomName
   *   The room name to dispatch the agent to.
   * @param string $metadata
   *   Optional, metadata to pass to the agent.
   * @param int|null $restartPolicy
   *   Optional, the job restart policy (LiveKit Cloud only).
   *   @see \Livekit\JobRestartPolicy for values.
   * @param string $deployment
   *   Optional, the deployment to dispatch to.
   * @param string[] $attributes
   *   Optional, attributes to pass to the agent.
   * @param string $threadId
   *   Optional, the agent thread (an AT_ ID) the dispatched job's call reads
   *   and writes. Empty means the call keeps no durable thread.
   *
   * @return \Livekit\AgentDispatch
   *   The created agent dispatch.
   */
  public function createDispatch(
    string $agentName,
    string $roomName,
    string $metadata = '',
    ?int $restartPolicy = NULL,
    string $deployment = '',
    array $attributes = [],
    string $threadId = ''
  ): AgentDispatch {
    $params = [
      'agent_name' => $agentName,
      'room' => $roomName,
      'metadata' => $metadata,
      'deployment' => $deployment,
      'attributes' => $attributes,
      'thread_id' => $threadId,
    ];
    if ($restartPolicy !== NULL) {
      $params['restart_policy'] = $restartPolicy;
    }
    return $this->rpc->CreateDispatch(
      $this->roomAdminAuthHeader($roomName),
      new CreateAgentDispatchRequest($params)
    );
  }

  /**
   * Delete an agent dispatch.
   *
   * @param string $dispatchId
   *   The dispatch ID to delete.
   * @param string $roomName
   *   The room name of the dispatch.
   *
   * @return \Livekit\AgentDispatch
   *   The deleted agent dispatch.
   */
  public function deleteDispatch(
    string $dispatchId,
    string $roomName
  ): AgentDispatch {
    return $this->rpc->DeleteDispatch(
      $this->roomAdminAuthHeader($roomName),
      new DeleteAgentDispatchRequest([
        'dispatch_id' => $dispatchId,
        'room' => $roomName,
      ])
    );
  }

  /**
   * Get an agent dispatch by ID.
   *
   * @param string $dispatchId
   *   The dispatch ID.
   * @param string $roomName
   *   The room name of the dispatch.
   *
   * @return \Livekit\AgentDispatch|null
   *   The agent dispatch, or null if not found.
   */
  public function getDispatch(
    string $dispatchId,
    string $roomName
  ): ?AgentDispatch {
    $response = $this->rpc->ListDispatch(
      $this->roomAdminAuthHeader($roomName),
      new ListAgentDispatchRequest([
        'dispatch_id' => $dispatchId,
        'room' => $roomName,
      ])
    );
    $dispatches = $response->getAgentDispatches();
    return $dispatches->count() > 0 ? $dispatches[0] : NULL;
  }

  /**
   * List all agent dispatches for a room.
   *
   * @param string $roomName
   *   The room name to list dispatches for.
   *
   * @return \Livekit\ListAgentDispatchResponse
   *   The list of agent dispatches.
   */
  public function listDispatch(string $roomName): ListAgentDispatchResponse {
    return $this->rpc->ListDispatch(
      $this->roomAdminAuthHeader($roomName),
      new ListAgentDispatchRequest([
        'room' => $roomName,
      ])
    );
  }

}
