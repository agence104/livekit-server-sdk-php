<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\AgentServiceClient;
use Livekit\AgentSecret;
use Livekit\CreateAgentRequest;
use Livekit\CreateAgentV2Request;
use Livekit\CreatePrivateLinkRequest;
use Livekit\DeleteAgentRequest;
use Livekit\DeployAgentRequest;
use Livekit\DeployAgentV2Request;
use Livekit\PromoteAgentRequest;
use Livekit\RollbackAgentRequest;
use Livekit\UpdateAgentSecretsRequest;
use PHPUnit\Framework\TestCase;

/**
 * Tests the AgentServiceClient class.
 */
class AgentServiceClientTest extends TestCase {

  /**
   * The agent client instance.
   */
  private AgentServiceClient $client;

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    try {
      $this->client = new AgentServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up AgentServiceClient: ' . $e->getMessage());
    }
  }

  /**
   * Tests that the Cloud Agents API host is derived from the project URL.
   *
   * @param string $host
   *   The project URL given to the client.
   * @param string $expected
   *   The URL the generated client sends requests to.
   *
   * @dataProvider agentsHostProvider
   */
  public function testAgentsHost(string $host, string $expected): void {
    $saved = getenv('LK_AGENTS_URL');
    putenv('LK_AGENTS_URL');
    try {
      $client = new AgentServiceClient($host, 'key', 'secret');
      $rpc = (new \ReflectionProperty($client, 'rpc'))->getValue($client);
      $this->assertSame($expected, (new \ReflectionProperty($rpc, 'addr'))->getValue($rpc));
    }
    finally {
      putenv($saved === FALSE ? 'LK_AGENTS_URL' : 'LK_AGENTS_URL=' . $saved);
    }
  }

  /**
   * Provides project URLs and the agents host each one maps to.
   *
   * @return array<string, string[]>
   *   The project URL and expected agents host, keyed by case.
   */
  public static function agentsHostProvider(): array {
    return [
      'project url' => ['https://my-project.livekit.cloud', 'https://agents.livekit.cloud'],
      'websocket url' => ['wss://my-project.livekit.cloud', 'https://agents.livekit.cloud'],
      'agents host unchanged' => ['https://agents.livekit.cloud', 'https://agents.livekit.cloud'],
      'staging project url' => ['https://my-project.staging.livekit.cloud', 'https://agents.staging.livekit.cloud'],
      'project name containing localhost' => ['wss://my-localhost-project.livekit.cloud', 'https://agents.livekit.cloud'],
      'project name containing 127' => ['https://test-127-app.livekit.cloud', 'https://agents.livekit.cloud'],
      'localhost unchanged' => ['http://localhost:7880', 'http://localhost:7880'],
      'loopback unchanged' => ['http://127.0.0.1:7880', 'http://127.0.0.1:7880'],
      'websocket localhost unchanged' => ['ws://localhost:7880', 'http://localhost:7880'],
    ];
  }

  /**
   * Tests that LK_AGENTS_URL overrides the derived agents host.
   */
  public function testAgentsHostOverride(): void {
    $saved = getenv('LK_AGENTS_URL');
    putenv('LK_AGENTS_URL=https://agents.example.com');
    try {
      $client = new AgentServiceClient('https://my-project.livekit.cloud', 'key', 'secret');
      $rpc = (new \ReflectionProperty($client, 'rpc'))->getValue($client);
      $this->assertSame('https://agents.example.com', (new \ReflectionProperty($rpc, 'addr'))->getValue($rpc));
    }
    finally {
      putenv($saved === FALSE ? 'LK_AGENTS_URL' : 'LK_AGENTS_URL=' . $saved);
    }
  }

  /**
   * Tests that every wrapper RPC exists on the generated Twirp client.
   */
  public function testWrapperTargetsExistOnGeneratedClient(): void {
    foreach ([
      'CreateAgent',
      'CreateAgentV2',
      'PromoteAgent',
      'ListAgents',
      'ListAgentVersions',
      'ListAgentSecrets',
      'UpdateAgent',
      'RestartAgent',
      'DeployAgent',
      'DeployAgentV2',
      'UpdateAgentSecrets',
      'RollbackAgent',
      'DeleteAgent',
      'GetClientSettings',
      'CreatePrivateLink',
      'DestroyPrivateLink',
      'ListPrivateLinks',
      'GetPrivateLinkStatus',
    ] as $rpc) {
      $this->assertTrue(
        method_exists(\Livekit\CloudAgentClient::class, $rpc),
        "Generated client is missing the $rpc RPC."
      );
    }
  }

  /**
   * Tests that all request messages used by the client can be constructed.
   *
   * This guards against field-name drift between the wrapper and the
   * generated code.
   */
  public function testRequestConstruction(): void {
    $secret = new AgentSecret([
      'name' => 'MY_SECRET',
      'value' => 'value',
    ]);

    $create = new CreateAgentRequest([
      'agent_name' => 'my-agent',
      'secrets' => [$secret],
      'regions' => ['us-east-1'],
    ]);
    $this->assertEquals('my-agent', $create->getAgentName());

    $createV2 = new CreateAgentV2Request([
      'secrets' => [$secret],
      'regions' => ['us-east-1'],
    ]);
    $this->assertCount(1, $createV2->getSecrets());

    $deploy = new DeployAgentRequest([
      'agent_id' => 'agent-id',
      'secrets' => [$secret],
      'deployment' => 'prod',
      'attributes' => ['env' => 'prod'],
    ]);
    $this->assertEquals('prod', $deploy->getDeployment());

    $deployV2 = new DeployAgentV2Request([
      'agent_id' => 'agent-id',
      'secrets' => [$secret],
      'deployment' => 'prod',
      'attributes' => ['env' => 'prod'],
    ]);
    $this->assertEquals('agent-id', $deployV2->getAgentId());

    $promote = new PromoteAgentRequest([
      'agent_id' => 'agent-id',
      'src_deployment' => 'staging',
      'dst_deployment' => 'prod',
    ]);
    $this->assertEquals('staging', $promote->getSrcDeployment());

    $updateSecrets = new UpdateAgentSecretsRequest([
      'agent_id' => 'agent-id',
      'agent_name' => '',
      'overwrite' => FALSE,
      'secrets' => [$secret],
      'remove' => ['OLD_SECRET'],
    ]);
    $this->assertCount(1, $updateSecrets->getSecrets());

    $rollback = new RollbackAgentRequest([
      'agent_id' => 'agent-id',
      'agent_name' => '',
      'version' => 'v1.0.0',
    ]);
    $this->assertEquals('v1.0.0', $rollback->getVersion());

    $delete = new DeleteAgentRequest([
      'agent_id' => 'agent-id',
      'agent_name' => '',
      'deployment' => 'prod',
    ]);
    $this->assertEquals('prod', $delete->getDeployment());

    $privateLink = new CreatePrivateLinkRequest([
      'name' => 'my-link',
      'region' => 'us-east-1',
      'port' => 443,
      'endpoint' => 'vpce-xxx',
      'cloud_region' => 'aws-us-east-1',
    ]);
    $this->assertEquals(443, $privateLink->getPort());
  }

}
