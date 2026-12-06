<?php

namespace Agence104\LiveKit;

use Livekit\ClientSettingsRequest;
use Livekit\ClientSettingsResponse;
use Livekit\CloudAgentClient as LKCloudAgentClient;
use Livekit\CreateAgentRequest;
use Livekit\CreateAgentResponse;
use Livekit\CreateAgentV2Request;
use Livekit\CreateAgentV2Response;
use Livekit\CreatePrivateLinkRequest;
use Livekit\CreatePrivateLinkResponse;
use Livekit\DeleteAgentRequest;
use Livekit\DeleteAgentResponse;
use Livekit\DeployAgentRequest;
use Livekit\DeployAgentResponse;
use Livekit\DeployAgentV2Request;
use Livekit\DeployAgentV2Response;
use Livekit\DestroyPrivateLinkRequest;
use Livekit\DestroyPrivateLinkResponse;
use Livekit\GetPrivateLinkStatusRequest;
use Livekit\GetPrivateLinkStatusResponse;
use Livekit\ListAgentSecretsRequest;
use Livekit\ListAgentSecretsResponse;
use Livekit\ListAgentsRequest;
use Livekit\ListAgentsResponse;
use Livekit\ListAgentVersionsRequest;
use Livekit\ListAgentVersionsResponse;
use Livekit\ListPrivateLinksRequest;
use Livekit\ListPrivateLinksResponse;
use Livekit\PromoteAgentRequest;
use Livekit\PromoteAgentResponse;
use Livekit\RestartAgentRequest;
use Livekit\RestartAgentResponse;
use Livekit\RollbackAgentRequest;
use Livekit\RollbackAgentResponse;
use Livekit\UpdateAgentRequest;
use Livekit\UpdateAgentResponse;
use Livekit\UpdateAgentSecretsRequest;
use Livekit\UpdateAgentSecretsResponse;
use Psr\Http\Client\ClientInterface;

/**
 * Define the Agent service client for LiveKit Cloud.
 */
class AgentServiceClient extends BaseServiceClient {

  /**
   * The Twirp RPC adapter for client implementation.
   */
  protected LKCloudAgentClient $rpc;

  /**
   * AgentServiceClient class constructor.
   *
   * The Cloud Agents API is not served from the project URL but from the
   * agents host of its domain: https://my-project.livekit.cloud maps to
   * https://agents.livekit.cloud. Set the LK_AGENTS_URL environment variable
   * to use another agents host as given.
   *
   * @param string|null $host
   *   The project URL, i.e. 'https://my-project.livekit.cloud', can be set
   *   in env var LIVEKIT_URL.
   * @param string|null $apiKey
   *   The API Key, can be set in env var LIVEKIT_API_KEY.
   * @param string|null $apiSecret
   *   The API Secret Key, can be set in env var LIVEKIT_API_SECRET.
   *
   * @throws \Exception
   */
  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL, ?ClientInterface $httpClient = NULL) {
    parent::__construct($host, $apiKey, $apiSecret, $httpClient);
    $this->rpc = new LKCloudAgentClient($this->agentsHost($this->host), $this->httpClient);
  }

  /**
   * Derive the Cloud Agents API host from the project URL.
   *
   * Mirrors the Go server SDK: LK_AGENTS_URL wins when set, otherwise the
   * first label of the project host is replaced with "agents". Local hosts
   * are used as given.
   *
   * @param string $host
   *   The project URL, already converted to http(s) by the base class.
   *
   * @return string
   *   The Cloud Agents API host.
   */
  protected function agentsHost(string $host): string {
    $override = getenv('LK_AGENTS_URL');
    if ($override) {
      return $override;
    }
    // Compare the whole hostname, so a Cloud project whose name contains
    // "localhost" or "127" is still routed to the agents host.
    $hostname = parse_url($host, PHP_URL_HOST);
    if ($hostname === 'localhost' || $hostname === '127.0.0.1') {
      return $host;
    }
    return preg_replace('#^https?://[^./]+\.#', 'https://agents.', $host);
  }

  /**
   * Create an agent.
   *
   * @param array $regions
   *   The regions to deploy the agent to.
   * @param \Livekit\AgentSecret[] $secrets
   *   Optional, the secrets for the agent.
   *
   * @return \Livekit\CreateAgentResponse
   *   The response containing the created agent details and presigned URL.
   */
  public function createAgent(
    array $regions = [],
    array $secrets = []
  ): CreateAgentResponse {
    return $this->rpc->CreateAgent(
      $this->agentAdminAuthHeader(),
      new CreateAgentRequest([
        'regions' => $regions,
        'secrets' => $secrets,
      ])
    );
  }

  /**
   * List agents.
   *
   * @param string $agentName
   *   Optional, filter by agent name.
   * @param string $agentId
   *   Optional, filter by agent ID.
   *
   * @return \Livekit\ListAgentsResponse
   *   The response containing the list of agents.
   */
  public function listAgents(
    string $agentName = '',
    string $agentId = ''
  ): ListAgentsResponse {
    return $this->rpc->ListAgents(
      $this->agentAdminAuthHeader(),
      new ListAgentsRequest([
        'agent_name' => $agentName,
        'agent_id' => $agentId,
      ])
    );
  }

  /**
   * List agent versions.
   *
   * @param string $agentId
   *   Optional, the agent ID.
   * @param string $agentName
   *   Optional, the agent name.
   *
   * @return \Livekit\ListAgentVersionsResponse
   *   The response containing the list of agent versions.
   */
  public function listAgentVersions(
    string $agentId = '',
    string $agentName = ''
  ): ListAgentVersionsResponse {
    return $this->rpc->ListAgentVersions(
      $this->agentAdminAuthHeader(),
      new ListAgentVersionsRequest([
        'agent_id' => $agentId,
        'agent_name' => $agentName,
      ])
    );
  }

  /**
   * List agent secrets.
   *
   * @param string $agentId
   *   Optional, the agent ID.
   * @param string $agentName
   *   Optional, the agent name.
   *
   * @return \Livekit\ListAgentSecretsResponse
   *   The response containing the list of agent secrets.
   */
  public function listAgentSecrets(
    string $agentId = '',
    string $agentName = ''
  ): ListAgentSecretsResponse {
    return $this->rpc->ListAgentSecrets(
      $this->agentAdminAuthHeader(),
      new ListAgentSecretsRequest([
        'agent_id' => $agentId,
        'agent_name' => $agentName,
      ])
    );
  }

  /**
   * Update an agent.
   *
   * @param string $agentId
   *   The agent ID to update.
   * @param array $regions
   *   Optional, the regions to deploy to.
   * @param \Livekit\AgentSecret[] $secrets
   *   Optional, the secrets for the agent.
   *
   * @return \Livekit\UpdateAgentResponse
   *   The response indicating success.
   */
  public function updateAgent(
    string $agentId,
    array $regions = [],
    array $secrets = []
  ): UpdateAgentResponse {
    return $this->rpc->UpdateAgent(
      $this->agentAdminAuthHeader(),
      new UpdateAgentRequest([
        'agent_id' => $agentId,
        'regions' => $regions,
        'secrets' => $secrets,
      ])
    );
  }

  /**
   * Restart an agent.
   *
   * @param string $agentId
   *   The agent ID to restart.
   *
   * @return \Livekit\RestartAgentResponse
   *   The response indicating success.
   */
  public function restartAgent(string $agentId): RestartAgentResponse {
    return $this->rpc->RestartAgent(
      $this->agentAdminAuthHeader(),
      new RestartAgentRequest([
        'agent_id' => $agentId,
      ])
    );
  }

  /**
   * Deploy an agent.
   *
   * @param string $agentId
   *   The agent ID to deploy.
   * @param \Livekit\AgentSecret[] $secrets
   *   Optional, the secrets for the agent.
   * @param string $deployment
   *   Optional, the deployment to target.
   * @param string[] $attributes
   *   Optional, attributes to tag the deployed version with.
   *
   * @return \Livekit\DeployAgentResponse
   *   The response containing deploy details and presigned URL.
   */
  public function deployAgent(
    string $agentId,
    array $secrets = [],
    string $deployment = '',
    array $attributes = []
  ): DeployAgentResponse {
    return $this->rpc->DeployAgent(
      $this->agentAdminAuthHeader(),
      new DeployAgentRequest([
        'agent_id' => $agentId,
        'secrets' => $secrets,
        'deployment' => $deployment,
        'attributes' => $attributes,
      ])
    );
  }

  /**
   * Update agent secrets.
   *
   * @param string $agentId
   *   The agent ID.
   * @param \Livekit\AgentSecret[] $secrets
   *   The secrets to add or update.
   * @param string $agentName
   *   Optional, the agent name.
   * @param bool $overwrite
   *   Optional, whether to overwrite all existing secrets.
   * @param string[] $remove
   *   Optional, names of secrets to remove.
   *
   * @return \Livekit\UpdateAgentSecretsResponse
   *   The response indicating success.
   */
  public function updateAgentSecrets(
    string $agentId,
    array $secrets,
    string $agentName = '',
    bool $overwrite = FALSE,
    array $remove = []
  ): UpdateAgentSecretsResponse {
    return $this->rpc->UpdateAgentSecrets(
      $this->agentAdminAuthHeader(),
      new UpdateAgentSecretsRequest([
        'agent_id' => $agentId,
        'agent_name' => $agentName,
        'overwrite' => $overwrite,
        'secrets' => $secrets,
        'remove' => $remove,
      ])
    );
  }

  /**
   * Rollback an agent to a previous version.
   *
   * @param string $agentId
   *   The agent ID.
   * @param string $version
   *   The version to rollback to.
   * @param string $agentName
   *   Optional, the agent name.
   *
   * @return \Livekit\RollbackAgentResponse
   *   The response indicating success.
   */
  public function rollbackAgent(
    string $agentId,
    string $version,
    string $agentName = ''
  ): RollbackAgentResponse {
    return $this->rpc->RollbackAgent(
      $this->agentAdminAuthHeader(),
      new RollbackAgentRequest([
        'agent_id' => $agentId,
        'agent_name' => $agentName,
        'version' => $version,
      ])
    );
  }

  /**
   * Delete an agent.
   *
   * @param string $agentId
   *   Optional, the agent ID.
   * @param string $agentName
   *   Optional, the agent name.
   * @param string $deployment
   *   Optional, the deployment to delete.
   *
   * @return \Livekit\DeleteAgentResponse
   *   The response indicating success.
   */
  public function deleteAgent(
    string $agentId = '',
    string $agentName = '',
    string $deployment = ''
  ): DeleteAgentResponse {
    return $this->rpc->DeleteAgent(
      $this->agentAdminAuthHeader(),
      new DeleteAgentRequest([
        'agent_id' => $agentId,
        'agent_name' => $agentName,
        'deployment' => $deployment,
      ])
    );
  }

  /**
   * Create a new agent (V2).
   *
   * The response contains the created agent ID; use deployAgentV2() to
   * upload and deploy the agent source.
   *
   * @param \Livekit\AgentSecret[] $secrets
   *   Optional, the secrets for the agent.
   * @param string[] $regions
   *   Optional, the regions the agent should be deployed to.
   *
   * @return \Livekit\CreateAgentV2Response
   *   The response containing the created agent ID and server regions.
   */
  public function createAgentV2(
    array $secrets = [],
    array $regions = []
  ): CreateAgentV2Response {
    return $this->rpc->CreateAgentV2(
      $this->agentAdminAuthHeader(),
      new CreateAgentV2Request([
        'secrets' => $secrets,
        'regions' => $regions,
      ])
    );
  }

  /**
   * Deploy an agent (V2).
   *
   * @param string $agentId
   *   The agent ID to deploy.
   * @param \Livekit\AgentSecret[] $secrets
   *   Optional, the secrets for the agent.
   * @param string $deployment
   *   Optional, the deployment to target.
   * @param string[] $attributes
   *   Optional, attributes to tag the deployed version with.
   *
   * @return \Livekit\DeployAgentV2Response
   *   The response containing deploy details and the presigned POST request
   *   for the source upload.
   */
  public function deployAgentV2(
    string $agentId,
    array $secrets = [],
    string $deployment = '',
    array $attributes = []
  ): DeployAgentV2Response {
    return $this->rpc->DeployAgentV2(
      $this->agentAdminAuthHeader(),
      new DeployAgentV2Request([
        'agent_id' => $agentId,
        'secrets' => $secrets,
        'deployment' => $deployment,
        'attributes' => $attributes,
      ])
    );
  }

  /**
   * Promote an agent version from one deployment to another.
   *
   * @param string $agentId
   *   The agent ID.
   * @param string $srcDeployment
   *   The source deployment.
   * @param string $dstDeployment
   *   The destination deployment.
   *
   * @return \Livekit\PromoteAgentResponse
   *   The response indicating success and the promoted version tag.
   */
  public function promoteAgent(
    string $agentId,
    string $srcDeployment,
    string $dstDeployment
  ): PromoteAgentResponse {
    return $this->rpc->PromoteAgent(
      $this->agentAdminAuthHeader(),
      new PromoteAgentRequest([
        'agent_id' => $agentId,
        'src_deployment' => $srcDeployment,
        'dst_deployment' => $dstDeployment,
      ])
    );
  }

  /**
   * Get client settings.
   *
   * @return \Livekit\ClientSettingsResponse
   *   The response containing client settings.
   */
  public function getClientSettings(): ClientSettingsResponse {
    return $this->rpc->GetClientSettings(
      $this->agentAdminAuthHeader(),
      new ClientSettingsRequest()
    );
  }

  /**
   * Create a private link.
   *
   * @param string $name
   *   The name of the private link.
   * @param string $region
   *   The region for the private link.
   * @param int $port
   *   The port for the private link.
   * @param string $endpoint
   *   The endpoint for the private link.
   * @param string $cloudRegion
   *   Optional, the cloud region for the private link.
   *
   * @return \Livekit\CreatePrivateLinkResponse
   *   The response containing the created private link.
   */
  public function createPrivateLink(
    string $name,
    string $region,
    int $port,
    string $endpoint,
    string $cloudRegion = ''
  ): CreatePrivateLinkResponse {
    $params = [
      'name' => $name,
      'region' => $region,
      'port' => $port,
      'endpoint' => $endpoint,
    ];
    if ($cloudRegion !== '') {
      $params['cloud_region'] = $cloudRegion;
    }
    return $this->rpc->CreatePrivateLink(
      $this->agentAdminAuthHeader(),
      new CreatePrivateLinkRequest($params)
    );
  }

  /**
   * Destroy a private link.
   *
   * @param string $privateLinkId
   *   The private link ID to destroy.
   *
   * @return \Livekit\DestroyPrivateLinkResponse
   *   The response confirming the destruction.
   */
  public function destroyPrivateLink(string $privateLinkId): DestroyPrivateLinkResponse {
    return $this->rpc->DestroyPrivateLink(
      $this->agentAdminAuthHeader(),
      new DestroyPrivateLinkRequest([
        'private_link_id' => $privateLinkId,
      ])
    );
  }

  /**
   * List private links.
   *
   * @return \Livekit\ListPrivateLinksResponse
   *   The response containing the list of private links.
   */
  public function listPrivateLinks(): ListPrivateLinksResponse {
    return $this->rpc->ListPrivateLinks(
      $this->agentAdminAuthHeader(),
      new ListPrivateLinksRequest()
    );
  }

  /**
   * Get private link status.
   *
   * @param string $privateLinkId
   *   The private link ID.
   *
   * @return \Livekit\GetPrivateLinkStatusResponse
   *   The response containing the private link status.
   */
  public function getPrivateLinkStatus(string $privateLinkId): GetPrivateLinkStatusResponse {
    return $this->rpc->GetPrivateLinkStatus(
      $this->agentAdminAuthHeader(),
      new GetPrivateLinkStatusRequest([
        'private_link_id' => $privateLinkId,
      ])
    );
  }

  /**
   * Generates the auth header for cloud agent operations.
   *
   * @return array
   *   The authorization context.
   */
  private function agentAdminAuthHeader(): array {
    $agentGrant = (new AgentGrant())->setAdmin();
    return $this->authHeader(agentGrant: $agentGrant);
  }

}
