<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\AccessToken;
use Agence104\LiveKit\AccessTokenOptions;
use Agence104\LiveKit\AgentGrant;
use Agence104\LiveKit\InferenceGrant;
use Agence104\LiveKit\ObservabilityGrant;
use Agence104\LiveKit\RoomAgentDispatch;
use Agence104\LiveKit\RoomConfiguration;
use Agence104\LiveKit\SIPGrant;
use Agence104\LiveKit\VideoGrant;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Livekit\AliOSSUpload;
use Livekit\AutoParticipantEgress;
use Livekit\AutoTrackEgress;
use Livekit\AzureBlobUpload;
use Livekit\EncodedFileOutput;
use Livekit\GCPUpload;
use Livekit\ImageOutput;
use Livekit\JobRestartPolicy;
use Livekit\ProxyConfig;
use Livekit\RoomCompositeEgressRequest;
use Livekit\RoomEgress;
use Livekit\S3Upload;
use Livekit\SegmentedFileOutput;
use Livekit\StreamOutput;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/RunsWithoutDecoderTrait.php';

/**
 * Test the AccessToken class.
 */
class AccessTokenTest extends TestCase {

  use RunsWithoutDecoderTrait;

  /**
   * The test API key.
   */
  protected string $testApiKey;

  /**
   * The test API secret.
   */
  protected string $testSecret;

  /**
   * {@inheritDoc}
   */
  public function setUp(): void {
    parent::setUp();
    $this->testApiKey = base64_encode(random_bytes(64));
    $this->testSecret = base64_encode(random_bytes(64));
  }

  /**
   * Test that encoded tokens are valid and can be decoded.
   */
  public function testEncodedTokensAreValid(): void {
    $options = (new AccessTokenOptions())
      ->setIdentity('me')
      ->setName('myname');

    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);

    $videoGrant = new VideoGrant();
    $videoGrant->setRoomName('myroom');
    $token->setGrant($videoGrant);

    $jwt = $token->toJwt();
    $decoded = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));

    $this->assertNotNull($decoded);
    $this->assertEquals('myname', $decoded->name);
    $this->assertTrue(isset($decoded->video));
    $this->assertEquals('myroom', $decoded->video->room);
  }

  /**
   * Test that identity is required only for join grants.
   */
  public function testIdentityRequirements(): void {
    // Test empty identity for create.
    $options = (new AccessTokenOptions())
      ->setIdentity('me')
      ->setName('myname');
    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);

    $videoGrant = new VideoGrant();
    $videoGrant->setRoomCreate();
    $token->setGrant($videoGrant);

    $this->assertNotEmpty($token->toJwt());

    // Test error when identity is not provided for join.
    $token = new AccessToken($this->testApiKey, $this->testSecret);
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomJoin();
    $token->setGrant($videoGrant);

    $this->expectException(\Exception::class);
    $token->toJwt();
  }

  /**
   * Test that token verification works correctly.
   */
  public function testTokenVerification(): void {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomCreate();

    $sipGrant = new SIPGrant();
    $sipGrant->setAdmin();

    $token = new AccessToken($this->testApiKey, $this->testSecret);
    $token->setSha256('abcdefg');
    $token->setGrant($videoGrant);
    $token->setSipGrant($sipGrant);
    $token->setAttributes(['foo' => 'bar', 'live' => 'kit']);
    $jwt = $token->toJwt();

    $token = new AccessToken($this->testApiKey, $this->testSecret);
    $decoded = $token->fromJwt($jwt);

    $this->assertNotNull($decoded);
    $this->assertEquals('abcdefg', $decoded->getSha256());
    $this->assertTrue($decoded->getVideoGrant()->isRoomCreate());
    $this->assertTrue($decoded->getSipGrant()->isAdmin());
    $this->assertEquals(['foo' => 'bar', 'live' => 'kit'], $decoded->getAttributes());
  }

  /**
   * Test that adding grants does not overwrite existing grants.
   */
  public function testGrantsNotOverwritten(): void {
    $options = new AccessTokenOptions();
    $options->setIdentity('me');
    $options->setName('myname');

    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomCreate();
    $videoGrant->setRoomJoin();
    $token->setGrant($videoGrant);

    $jwt = $token->toJwt();
    $decoded = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));

    $this->assertTrue($decoded->video->roomCreate);
    $this->assertTrue($decoded->video->roomJoin);
  }

  /**
   * Test SIP grant functionality.
   */
  public function testSipGrant(): void {
    $options = new AccessTokenOptions();
    $options->setIdentity('me');
    $options->setName('myname');

    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);

    $sipGrant = new SIPGrant();
    $sipGrant->setAdmin();
    $token->setSipGrant($sipGrant);

    $jwt = $token->toJwt();
    $decoded = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));

    $this->assertTrue($decoded->sip->admin);
    $this->assertFalse(isset($decoded->sip->call));

    // Test call grant.
    $sipGrant = new SIPGrant();
    $sipGrant->setCall();
    $token->setSipGrant($sipGrant);

    $jwt = $token->toJwt();
    $decoded = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));

    $this->assertTrue($decoded->sip->call);
    $this->assertFalse(isset($decoded->sip->admin));
  }

  /**
   * Test that metadata is properly set and retrieved.
   */
  public function testMetadata(): void {
    $options = new AccessTokenOptions();
    $options->setIdentity('me');
    $options->setName('myname');
    $options->setMetadata('{"key":"value"}');

    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);
    $jwt = $token->toJwt();
    $decoded = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));

    $this->assertEquals('{"key":"value"}', $decoded->metadata);
  }

  /**
   * Test that attributes are properly set and retrieved.
   */
  public function testAttributes(): void {
    $options = new AccessTokenOptions();
    $options->setIdentity('me');
    $options->setAttributes([
      'department' => 'engineering',
      'role' => 'admin',
    ]);

    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);
    $jwt = $token->toJwt();
    $decoded = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));

    $this->assertEquals('engineering', $decoded->attributes->department);
    $this->assertEquals('admin', $decoded->attributes->role);
  }

  /**
   * Test that RoomAgentDispatch class works correctly.
   */
  public function testRoomAgentDispatch(): void {
    // Test empty constructor
    $agent = new RoomAgentDispatch();
    $this->assertNull($agent->getAgentName());
    $this->assertNull($agent->getMetadata());
    $this->assertEquals([], $agent->getData());

    // Test constructor with properties
    $agent = new RoomAgentDispatch([
      'agentName' => 'my-agent',
      'metadata' => 'agent metadata',
    ]);
    $this->assertEquals('my-agent', $agent->getAgentName());
    $this->assertEquals('agent metadata', $agent->getMetadata());
    $this->assertEquals([
      'agentName' => 'my-agent',
      'metadata' => 'agent metadata',
    ], $agent->getData());

    // Test setters with method chaining
    $agent = (new RoomAgentDispatch())
      ->setAgentName('test-agent')
      ->setMetadata('test metadata');
    
    $this->assertEquals('test-agent', $agent->getAgentName());
    $this->assertEquals('test metadata', $agent->getMetadata());
    $this->assertEquals([
      'agentName' => 'test-agent',
      'metadata' => 'test metadata',
    ], $agent->getData());

    // Test getData() filters null values
    $agent = new RoomAgentDispatch(['agentName' => 'only-name']);
    $this->assertEquals(['agentName' => 'only-name'], $agent->getData());

    $agent = new RoomAgentDispatch(['metadata' => 'only-metadata']);
    $this->assertEquals(['metadata' => 'only-metadata'], $agent->getData());
  }

  /**
   * Test that RoomConfiguration class works correctly with agent dispatch.
   */
  public function testRoomConfiguration(): void {
    // Test constructor with properties
    $config = new RoomConfiguration([
      'name' => 'test-room',
      'emptyTimeout' => 60,
      'maxParticipants' => 10,
    ]);
    $this->assertEquals('test-room', $config->getName());
    $this->assertEquals(60, $config->getEmptyTimeout());
    $this->assertEquals(10, $config->getMaxParticipants());
    $this->assertNull($config->getAgents());

    // Test all getters/setters
    $config = new RoomConfiguration();
    $config->setName('my-room')
      ->setEmptyTimeout(120)
      ->setDepartureTimeout(60)
      ->setMaxParticipants(50)
      ->setMinPlayoutDelay(100)
      ->setMaxPlayoutDelay(500)
      ->setSyncStreams(TRUE);

    $this->assertEquals('my-room', $config->getName());
    $this->assertEquals(120, $config->getEmptyTimeout());
    $this->assertEquals(60, $config->getDepartureTimeout());
    $this->assertEquals(50, $config->getMaxParticipants());
    $this->assertEquals(100, $config->getMinPlayoutDelay());
    $this->assertEquals(500, $config->getMaxPlayoutDelay());
    $this->assertTrue($config->isSyncStreams());

    // Test getData without agents
    $data = $config->getData();
    $this->assertEquals('my-room', $data['name']);
    $this->assertEquals(120, $data['emptyTimeout']);
    $this->assertEquals(60, $data['departureTimeout']);
    $this->assertEquals(50, $data['maxParticipants']);
    $this->assertEquals(100, $data['minPlayoutDelay']);
    $this->assertEquals(500, $data['maxPlayoutDelay']);
    $this->assertTrue($data['syncStreams']);
    $this->assertArrayNotHasKey('agents', $data);

    // Test agents property with RoomAgentDispatch
    $agent1 = (new RoomAgentDispatch())
      ->setAgentName('agent-1')
      ->setMetadata('metadata-1');
    
    $agent2 = (new RoomAgentDispatch())
      ->setAgentName('agent-2');

    $config->setAgents([$agent1, $agent2]);
    $this->assertCount(2, $config->getAgents());
    $this->assertEquals($agent1, $config->getAgents()[0]);
    $this->assertEquals($agent2, $config->getAgents()[1]);

    // Test getData with agents serialization
    $data = $config->getData();
    $this->assertArrayHasKey('agents', $data);
    $this->assertCount(2, $data['agents']);
    $this->assertEquals([
      'agentName' => 'agent-1',
      'metadata' => 'metadata-1',
    ], $data['agents'][0]);
    $this->assertEquals([
      'agentName' => 'agent-2',
    ], $data['agents'][1]);

    // Test integration with AccessTokenOptions
    $options = new AccessTokenOptions();
    $options->setIdentity('me');
    $options->setRoomConfig($config);

    $this->assertEquals($config, $options->getRoomConfig());
  }

  /**
   * Test that agent, inference and observability grants round-trip.
   */
  public function testAgentInferenceObservabilityGrants(): void {
    $options = (new AccessTokenOptions())->setIdentity('me');
    $token = (new AccessToken($this->testApiKey, $this->testSecret, $options))
      ->setAgentGrant((new AgentGrant())->setAdmin()->setSimulationAdmin()->setDispatchAdmin())
      ->setInferenceGrant((new InferenceGrant())->setPerform())
      ->setObservabilityGrant((new ObservabilityGrant())->setWrite()->setClientWrite());

    $jwt = $token->toJwt();
    $payload = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));

    $this->assertTrue($payload->agent->admin);
    $this->assertTrue($payload->agent->simulationAdmin);
    $this->assertTrue($payload->agent->dispatchAdmin);
    $this->assertTrue($payload->inference->perform);
    $this->assertTrue($payload->observability->write);
    $this->assertTrue($payload->observability->clientWrite);

    $decoded = (new AccessToken($this->testApiKey, $this->testSecret))->fromJwt($jwt);
    $this->assertTrue($decoded->getAgentGrant()->isAdmin());
    $this->assertTrue($decoded->getAgentGrant()->isSimulationAdmin());
    $this->assertTrue($decoded->getAgentGrant()->isDispatchAdmin());
    $this->assertTrue($decoded->getInferenceGrant()->isPerform());
    $this->assertTrue($decoded->getObservabilityGrant()->isWrite());
    $this->assertTrue($decoded->getObservabilityGrant()->isClientWrite());
  }

  /**
   * Test that a token with only non-video grants can be generated.
   */
  public function testTokenWithoutVideoGrant(): void {
    $token = (new AccessToken($this->testApiKey, $this->testSecret))
      ->setAgentGrant((new AgentGrant())->setAdmin());

    $jwt = $token->toJwt();
    $payload = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));

    $this->assertTrue($payload->agent->admin);
    $this->assertFalse(isset($payload->video));
  }

  /**
   * Test the agent and canManageAgentSession video grant permissions.
   */
  public function testVideoGrantAgentPermissions(): void {
    $videoGrant = (new VideoGrant())
      ->setRoomJoin()
      ->setRoomName('myroom')
      ->setAgent()
      ->setCanManageAgentSession();

    $options = (new AccessTokenOptions())->setIdentity('me');
    $token = (new AccessToken($this->testApiKey, $this->testSecret, $options))
      ->setGrant($videoGrant);

    $payload = JWT::decode($token->toJwt(), new Key($this->testSecret, 'HS256'));
    $this->assertTrue($payload->video->agent);
    $this->assertTrue($payload->video->canManageAgentSession);
  }

  /**
   * Test the kind and roomPreset claims.
   */
  public function testKindAndRoomPreset(): void {
    $options = (new AccessTokenOptions())
      ->setIdentity('me')
      ->setKind('agent')
      ->setRoomPreset('my-preset');

    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);
    $token->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('myroom'));

    $payload = JWT::decode($token->toJwt(), new Key($this->testSecret, 'HS256'));
    $this->assertEquals('agent', $payload->kind);
    $this->assertEquals('my-preset', $payload->roomPreset);

    $decoded = (new AccessToken($this->testApiKey, $this->testSecret))->fromJwt($token->toJwt());
    $this->assertEquals('agent', $decoded->getKind());
    $this->assertEquals('my-preset', $decoded->getRoomPreset());
  }

  /**
   * Test AccessTokenOptions with snake_case constructor properties.
   */
  public function testAccessTokenOptionsSnakeCase(): void {
    $options = new AccessTokenOptions([
      'identity' => 'me',
      'room_preset' => 'my-preset',
      'kind' => 'agent',
      'attributes' => ['myKey' => 'value'],
    ]);

    $this->assertEquals('me', $options->getIdentity());
    $this->assertEquals('my-preset', $options->getRoomPreset());
    $this->assertEquals('agent', $options->getKind());
    // Attribute map keys must not be case-converted.
    $this->assertEquals(['myKey' => 'value'], $options->getAttributes());
  }

  /**
   * Test that a token carrying a room configuration can be decoded.
   */
  public function testFromJwtWithRoomConfiguration(): void {
    $config = new RoomConfiguration([
      'name' => 'my-config',
      'maxParticipants' => 10,
      'agents' => [
        new RoomAgentDispatch([
          'agentName' => 'my-agent',
          'metadata' => 'meta',
        ]),
      ],
    ]);

    $options = (new AccessTokenOptions())
      ->setIdentity('me')
      ->setRoomConfig($config);

    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);
    $token->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('myroom'));

    $decoded = (new AccessToken($this->testApiKey, $this->testSecret))->fromJwt($token->toJwt());

    $roomConfig = $decoded->getRoomConfig();
    $this->assertNotNull($roomConfig);
    $this->assertEquals('my-config', $roomConfig->getName());
    $this->assertInstanceOf(RoomAgentDispatch::class, $roomConfig->getAgents()[0]);
    $this->assertEquals('my-agent', $roomConfig->getAgents()[0]->getAgentName());

    // Re-encoding the decoded configuration must not fail.
    $data = $roomConfig->getData();
    $this->assertEquals('my-agent', $data['agents'][0]['agentName']);
  }

  /**
   * Test that every room configuration field round-trips through a token.
   */
  public function testFromJwtWithFullRoomConfiguration(): void {
    $config = new RoomConfiguration([
      'name' => 'full-config',
      'metadata' => 'room metadata',
      'tags' => ['myTag' => 'value'],
      'egress' => new RoomEgress([
        'room' => new RoomCompositeEgressRequest([
          'file_outputs' => [new EncodedFileOutput(['filepath' => 'rec/{room_name}.mp4'])],
        ]),
      ]),
      'agents' => [
        [
          'agent_name' => 'my-agent',
          'restart_policy' => JobRestartPolicy::JRP_NEVER,
          'deployment' => 'prod',
          'attributes' => ['myKey' => 'value'],
        ],
      ],
    ]);

    $options = (new AccessTokenOptions())
      ->setIdentity('me')
      ->setRoomConfig($config);
    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);
    $token->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('myroom'));
    $jwt = $token->toJwt();

    // The claim is protojson: camelCase keys and user-defined map keys
    // intact, as the server's protojson parser expects.
    $payload = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));
    $this->assertEquals('room metadata', $payload->roomConfig->metadata);
    $this->assertEquals('value', $payload->roomConfig->tags->myTag);
    $this->assertEquals('rec/{room_name}.mp4', $payload->roomConfig->egress->room->fileOutputs[0]->filepath);
    $this->assertEquals(JobRestartPolicy::JRP_NEVER, $payload->roomConfig->agents[0]->restartPolicy);
    $this->assertEquals('prod', $payload->roomConfig->agents[0]->deployment);
    $this->assertEquals('value', $payload->roomConfig->agents[0]->attributes->myKey);

    $decoded = (new AccessToken($this->testApiKey, $this->testSecret))->fromJwt($jwt);
    $roomConfig = $decoded->getRoomConfig();
    $this->assertEquals('room metadata', $roomConfig->getMetadata());
    $this->assertEquals(['myTag' => 'value'], $roomConfig->getTags());
    $this->assertInstanceOf(RoomEgress::class, $roomConfig->getEgress());
    $this->assertEquals('rec/{room_name}.mp4', $roomConfig->getEgress()->getRoom()->getFileOutputs()[0]->getFilepath());
    $agent = $roomConfig->getAgents()[0];
    $this->assertEquals('my-agent', $agent->getAgentName());
    $this->assertEquals(JobRestartPolicy::JRP_NEVER, $agent->getRestartPolicy());
    $this->assertEquals('prod', $agent->getDeployment());
    $this->assertEquals(['myKey' => 'value'], $agent->getAttributes());
  }

  /**
   * Test the default and overridden token lifetime.
   */
  public function testDefaultTtl(): void {
    $options = (new AccessTokenOptions())->setIdentity('me');
    $payload = JWT::decode(
      (new AccessToken($this->testApiKey, $this->testSecret, $options))->toJwt(),
      new Key($this->testSecret, 'HS256')
    );
    // 6 hours, matching the other LiveKit SDKs.
    $this->assertEquals(6 * 60 * 60, $payload->exp - $payload->iat);

    $options->setTtl(600);
    $payload = JWT::decode(
      (new AccessToken($this->testApiKey, $this->testSecret, $options))->toJwt(),
      new Key($this->testSecret, 'HS256')
    );
    $this->assertEquals(600, $payload->exp - $payload->iat);
  }

  /**
   * Test decoding a token whose restart policy is written by enum name.
   *
   * Go and Python write the room configuration as protojson, which names
   * enums ("JRP_NEVER") instead of numbering them.
   */
  public function testFromJwtWithRestartPolicyName(): void {
    $jwt = JWT::encode([
      'iss' => $this->testApiKey,
      'sub' => 'me',
      'nbf' => time(),
      'exp' => time() + 60,
      'video' => ['roomJoin' => TRUE, 'room' => 'myroom'],
      'roomConfig' => [
        'agents' => [['agentName' => 'my-agent', 'restartPolicy' => 'JRP_NEVER']],
      ],
    ], $this->testSecret, 'HS256');

    $grants = (new AccessToken($this->testApiKey, $this->testSecret))->fromJwt($jwt);
    $agent = $grants->getRoomConfig()->getAgents()[0];
    $this->assertSame('my-agent', $agent->getAgentName());
    $this->assertSame(JobRestartPolicy::JRP_NEVER, $agent->getRestartPolicy());
  }

  /**
   * Test that a restart policy is accepted as a value, a name or a number.
   */
  public function testRoomAgentDispatchRestartPolicyForms(): void {
    $this->assertSame(JobRestartPolicy::JRP_NEVER, (new RoomAgentDispatch(['restartPolicy' => JobRestartPolicy::JRP_NEVER]))->getRestartPolicy());
    $this->assertSame(JobRestartPolicy::JRP_NEVER, (new RoomAgentDispatch(['restart_policy' => 'JRP_NEVER']))->getRestartPolicy());
    $this->assertSame(JobRestartPolicy::JRP_NEVER, (new RoomAgentDispatch(['restartPolicy' => (string) JobRestartPolicy::JRP_NEVER]))->getRestartPolicy());

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Unknown agent restart policy "JRP_SOMETIMES".');
    new RoomAgentDispatch(['restartPolicy' => 'JRP_SOMETIMES']);
  }

  /**
   * Test that map claims with numeric keys are encoded as JSON objects.
   */
  public function testNumericMapKeysEncodeAsObjects(): void {
    $config = (new RoomConfiguration())
      ->setTags(['0' => 'tag'])
      ->setAgents([new RoomAgentDispatch(['agentName' => 'a', 'attributes' => ['0' => 'agent']])]);
    $options = (new AccessTokenOptions())
      ->setIdentity('me')
      ->setAttributes(['0' => 'participant'])
      ->setRoomConfig($config);
    $jwt = (new AccessToken($this->testApiKey, $this->testSecret, $options))
      ->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('myroom'))
      ->toJwt();

    // Read the raw JSON, where a list and an object differ.
    $json = base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/'));
    $this->assertStringContainsString('"attributes":{"0":"participant"}', $json);
    $this->assertStringContainsString('"tags":{"0":"tag"}', $json);
    $this->assertStringContainsString('"attributes":{"0":"agent"}', $json);

    // The claims still decode back to the same maps.
    $grants = (new AccessToken($this->testApiKey, $this->testSecret))->fromJwt($jwt);
    $this->assertSame(['0' => 'participant'], $grants->getAttributes());
    $this->assertSame(['0' => 'tag'], $grants->getRoomConfig()->getTags());
    $this->assertSame(['0' => 'agent'], $grants->getRoomConfig()->getAgents()[0]->getAttributes());
  }

  /**
   * Test that falsy-but-meaningful option values reach the token.
   */
  public function testFalsyOptionsReachTheToken(): void {
    $options = new AccessTokenOptions([
      'identity' => '0',
      'name' => '0',
      'metadata' => '0',
      'attributes' => ['flag' => '0'],
    ]);
    $jwt = (new AccessToken($this->testApiKey, $this->testSecret, $options))
      ->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('myroom'))
      ->toJwt();

    $payload = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));
    $this->assertSame('0', $payload->sub);
    $this->assertSame('0', $payload->name);
    $this->assertSame('0', $payload->metadata);
    $this->assertSame('0', $payload->attributes->flag);
  }

  /**
   * Test that an empty identity still counts as missing for a join token.
   */
  public function testEmptyIdentityIsMissing(): void {
    $token = (new AccessToken($this->testApiKey, $this->testSecret, new AccessTokenOptions(['identity' => ''])))
      ->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('myroom'));

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Identity is required to join but has not been set.');
    $token->toJwt();
  }

  /**
   * Test that a second init() with empty values keeps the earlier values.
   */
  public function testSecondInitKeepsEarlierValues(): void {
    $token = (new AccessToken($this->testApiKey, $this->testSecret))
      ->init(new AccessTokenOptions([
        'identity' => 'me',
        'name' => 'Me',
        'metadata' => '{"a":1}',
        'attributes' => ['team' => 'sales'],
      ]))
      ->init(new AccessTokenOptions([
        'identity' => '',
        'name' => '',
        'metadata' => '',
        'attributes' => [],
      ]))
      ->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('myroom'));

    $payload = JWT::decode($token->toJwt(), new Key($this->testSecret, 'HS256'));
    $this->assertSame('me', $payload->sub);
    $this->assertSame('Me', $payload->name);
    $this->assertSame('{"a":1}', $payload->metadata);
    $this->assertSame('sales', $payload->attributes->team);
  }

  /**
   * Test that tokens with a missing, non-string or wrong issuer are rejected.
   *
   * @param array $claims
   *   The claims to sign.
   *
   * @dataProvider invalidIssuerProvider
   */
  public function testInvalidIssuerIsRejected(array $claims): void {
    $jwt = JWT::encode($claims + ['exp' => time() + 60], $this->testSecret, 'HS256');
    set_error_handler(function (int $level, string $message) {
      throw new \ErrorException($message, 0, $level);
    });
    try {
      $this->expectException(\Exception::class);
      $this->expectExceptionMessage('Invalid issuer.');
      (new AccessToken($this->testApiKey, $this->testSecret))->fromJwt($jwt);
    }
    finally {
      restore_error_handler();
    }
  }

  /**
   * Provides claims whose issuer must be rejected.
   *
   * @return array<string, array>
   *   The claims, keyed by case.
   */
  public static function invalidIssuerProvider(): array {
    return [
      'missing' => [['sub' => 'me']],
      'boolean' => [['iss' => TRUE, 'sub' => 'me']],
      'wrong key' => [['iss' => 'other-key', 'sub' => 'me']],
    ];
  }

  /**
   * Test that the kind details reach the token through the options.
   */
  public function testKindDetails(): void {
    $options = new AccessTokenOptions(['identity' => 'me', 'kind_details' => ['cloud_agent']]);
    $jwt = (new AccessToken($this->testApiKey, $this->testSecret, $options))->toJwt();

    $payload = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));
    $this->assertSame(['cloud_agent'], $payload->kindDetails);
    $grants = (new AccessToken($this->testApiKey, $this->testSecret))->fromJwt($jwt);
    $this->assertSame(['cloud_agent'], $grants->getKindDetails());

    // A filtered array keeps its keys; the claim must still be a list.
    $options = new AccessTokenOptions(['identity' => 'me', 'kind_details' => [1 => 'cloud_agent']]);
    $jwt = (new AccessToken($this->testApiKey, $this->testSecret, $options))->toJwt();
    $this->assertSame(['cloud_agent'], JWT::decode($jwt, new Key($this->testSecret, 'HS256'))->kindDetails);
    $grants = (new AccessToken($this->testApiKey, $this->testSecret))->fromJwt($jwt);
    $this->assertSame(['cloud_agent'], $grants->getKindDetails());
  }

  /**
   * Test that an empty agent dispatch encodes as a JSON object.
   */
  public function testEmptyAgentDispatchEncodesAsObject(): void {
    $options = (new AccessTokenOptions())
      ->setIdentity('me')
      ->setRoomConfig(new RoomConfiguration(['agents' => [[]]]));
    $jwt = (new AccessToken($this->testApiKey, $this->testSecret, $options))->toJwt();

    [, $body] = explode('.', $jwt);
    $claims = json_decode(JWT::urlsafeB64Decode($body));
    $this->assertEquals([new \stdClass()], $claims->roomConfig->agents);
    $this->assertStringContainsString('"agents":[{}]', JWT::urlsafeB64Decode($body));
  }

  /**
   * Test that custom agent objects exposing getData() are accepted, as in 1.x.
   */
  public function testCustomAgentObjectIsAccepted(): void {
    $agent = new class() {

      /**
       * Returns the dispatch properties.
       */
      public function getData(): array {
        return ['agentName' => 'custom-agent', 'restart_policy' => 'JRP_NEVER'];
      }

    };
    $dispatch = (new RoomConfiguration(['agents' => [$agent]]))->getAgents()[0];
    $this->assertSame('custom-agent', $dispatch->getAgentName());
    $this->assertSame(JobRestartPolicy::JRP_NEVER, $dispatch->getRestartPolicy());
  }

  /**
   * Test that an unsupported agent dispatch entry is rejected.
   */
  public function testUnsupportedAgentDispatchIsRejected(): void {
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Unsupported agent dispatch of type stdClass.');
    new RoomConfiguration(['agents' => [new \stdClass()]]);
  }

  /**
   * Test that a missing room in a video grant reads as NULL.
   */
  public function testVideoGrantWithoutRoom(): void {
    $this->assertNull((new VideoGrant())->getRoom());
    $this->assertArrayNotHasKey('room', (new VideoGrant())->setRoomCreate()->getData());
  }

  /**
   * Test that decoding an egress with integer fields names the missing extension.
   */
  public function testFromJwtEgressWithoutBcmath(): void {
    $result = $this->runWithoutDecoder('token-egress');

    $this->assertSame(\Exception::class, $result['error']);
    $this->assertSame('Decoding a room configuration egress requires the bcmath or protobuf PHP extension.', $result['message']);
  }

  /**
   * Builds a join token carrying the given egress in its room configuration.
   *
   * @param \Livekit\RoomEgress $egress
   *   The egress to start with the room.
   *
   * @return \Agence104\LiveKit\AccessToken
   *   The unsigned access token.
   */
  private function tokenWithEgress(RoomEgress $egress): AccessToken {
    $options = (new AccessTokenOptions())
      ->setIdentity('me')
      ->setRoomConfig((new RoomConfiguration())->setEgress($egress));
    return (new AccessToken($this->testApiKey, $this->testSecret, $options))
      ->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('myroom'));
  }

  /**
   * Egress configurations that carry sensitive credentials.
   *
   * @return array
   *   The test cases, each holding a RoomEgress.
   */
  public function sensitiveEgressProvider(): array {
    $s3 = new S3Upload(['access_key' => 'AKIA', 'secret' => 's3-secret', 'bucket' => 'b']);
    $gcp = new GCPUpload(['credentials' => '{"private_key":"x"}', 'bucket' => 'b']);
    $azure = new AzureBlobUpload(['account_name' => 'acct', 'account_key' => 'azure-key']);
    $ali = new AliOSSUpload(['access_key' => 'ali', 'secret' => 'ali-secret', 'bucket' => 'b']);

    return [
      'room file output, S3' => [new RoomEgress([
        'room' => new RoomCompositeEgressRequest([
          'file_outputs' => [new EncodedFileOutput(['filepath' => 'a.mp4', 's3' => $s3])],
        ]),
      ])],
      'room segment output, GCP' => [new RoomEgress([
        'room' => new RoomCompositeEgressRequest([
          'segment_outputs' => [new SegmentedFileOutput(['filename_prefix' => 'seg', 'gcp' => $gcp])],
        ]),
      ])],
      'room image output, Azure' => [new RoomEgress([
        'room' => new RoomCompositeEgressRequest([
          'image_outputs' => [new ImageOutput(['filename_prefix' => 'img', 'azure' => $azure])],
        ]),
      ])],
      'room deprecated file, AliOSS' => [new RoomEgress([
        'room' => new RoomCompositeEgressRequest([
          'file' => new EncodedFileOutput(['filepath' => 'a.mp4', 'aliOSS' => $ali]),
        ]),
      ])],
      'room deprecated segments, S3' => [new RoomEgress([
        'room' => new RoomCompositeEgressRequest([
          'segments' => new SegmentedFileOutput(['filename_prefix' => 'seg', 's3' => $s3]),
        ]),
      ])],
      'room stream output' => [new RoomEgress([
        'room' => new RoomCompositeEgressRequest([
          'stream_outputs' => [new StreamOutput(['urls' => ['rtmp://example.com/live/stream-key']])],
        ]),
      ])],
      'room deprecated stream' => [new RoomEgress([
        'room' => new RoomCompositeEgressRequest([
          'stream' => new StreamOutput(['urls' => ['rtmp://example.com/live/stream-key']]),
        ]),
      ])],
      'participant file output, S3' => [new RoomEgress([
        'participant' => new AutoParticipantEgress([
          'file_outputs' => [new EncodedFileOutput(['filepath' => 'a.mp4', 's3' => $s3])],
        ]),
      ])],
      'participant segment output, AliOSS' => [new RoomEgress([
        'participant' => new AutoParticipantEgress([
          'segment_outputs' => [new SegmentedFileOutput(['filename_prefix' => 'seg', 'aliOSS' => $ali])],
        ]),
      ])],
      'track egress, GCP' => [new RoomEgress([
        'tracks' => new AutoTrackEgress(['filepath' => 'track', 'gcp' => $gcp]),
      ])],
      'track egress, Azure' => [new RoomEgress([
        'tracks' => new AutoTrackEgress(['filepath' => 'track', 'azure' => $azure]),
      ])],
      'S3 session token' => [new RoomEgress([
        'tracks' => new AutoTrackEgress(['filepath' => 'track', 's3' => new S3Upload([
          'access_key' => 'AKIA', 'session_token' => 'token', 'bucket' => 'b',
        ])]),
      ])],
      'S3 assume role external ID' => [new RoomEgress([
        'tracks' => new AutoTrackEgress(['filepath' => 'track', 's3' => new S3Upload([
          'assume_role_arn' => 'arn:aws:iam::1:role/r', 'assume_role_external_id' => 'ext', 'bucket' => 'b',
        ])]),
      ])],
      'S3 proxy password' => [new RoomEgress([
        'tracks' => new AutoTrackEgress(['filepath' => 'track', 's3' => new S3Upload([
          'bucket' => 'b',
          'proxy' => new ProxyConfig(['url' => 'http://proxy', 'username' => 'u', 'password' => 'p']),
        ])]),
      ])],
      'GCP proxy password' => [new RoomEgress([
        'tracks' => new AutoTrackEgress(['filepath' => 'track', 'gcp' => new GCPUpload([
          'bucket' => 'b',
          'proxy' => new ProxyConfig(['url' => 'http://proxy', 'username' => 'u', 'password' => 'p']),
        ])]),
      ])],
      'S3 proxy URL password' => [new RoomEgress([
        'tracks' => new AutoTrackEgress(['filepath' => 'track', 's3' => new S3Upload([
          'bucket' => 'b',
          'proxy' => new ProxyConfig(['url' => 'http://u:p@proxy:8080']),
        ])]),
      ])],
      'GCP proxy URL password without scheme' => [new RoomEgress([
        'tracks' => new AutoTrackEgress(['filepath' => 'track', 'gcp' => new GCPUpload([
          'bucket' => 'b',
          'proxy' => new ProxyConfig(['url' => 'u:p@proxy:8080']),
        ])]),
      ])],
    ];
  }

  /**
   * Test that a token whose room egress carries credentials is not signed.
   *
   * @dataProvider sensitiveEgressProvider
   */
  public function testSensitiveCredentialsAreRejected(RoomEgress $egress): void {
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Room configuration should not contain sensitive credentials.');
    $this->tokenWithEgress($egress)->toJwt();
  }

  /**
   * Test that sensitive credentials are signed once explicitly allowed.
   *
   * @dataProvider sensitiveEgressProvider
   */
  public function testSensitiveCredentialsCanBeAllowed(RoomEgress $egress): void {
    $token = $this->tokenWithEgress($egress);
    $this->assertFalse($token->isAllowSensitiveCredentials());

    $jwt = $token->setAllowSensitiveCredentials()->toJwt();
    $payload = JWT::decode($jwt, new Key($this->testSecret, 'HS256'));
    $this->assertTrue(isset($payload->roomConfig->egress));
  }

  /**
   * Test that storage settings without a secret are allowed.
   */
  public function testStorageWithoutSecretIsAllowed(): void {
    $egress = new RoomEgress([
      'room' => new RoomCompositeEgressRequest([
        'file_outputs' => [new EncodedFileOutput([
          'filepath' => 'a.mp4',
          's3' => new S3Upload(['access_key' => 'AKIA', 'bucket' => 'b', 'region' => 'us-east-1']),
        ])],
      ]),
      'participant' => new AutoParticipantEgress([
        'segment_outputs' => [new SegmentedFileOutput([
          'filename_prefix' => 'seg',
          'azure' => new AzureBlobUpload(['account_name' => 'acct', 'container_name' => 'c']),
        ])],
      ]),
      'tracks' => new AutoTrackEgress(['filepath' => 'track', 's3' => new S3Upload([
        'assume_role_arn' => 'arn:aws:iam::1:role/r',
        'bucket' => 'b',
        'proxy' => new ProxyConfig(['url' => 'http://proxy', 'username' => 'u']),
      ])]),
    ]);

    $payload = JWT::decode($this->tokenWithEgress($egress)->toJwt(), new Key($this->testSecret, 'HS256'));
    $this->assertEquals('AKIA', $payload->roomConfig->egress->room->fileOutputs[0]->s3->accessKey);
  }

  /**
   * Test that a room configuration without egress passes the check.
   */
  public function testRoomConfigurationWithoutEgressPassesCheck(): void {
    (new RoomConfiguration(['name' => 'no-egress']))->checkCredentials();
    $this->addToAssertionCount(1);
  }

}
