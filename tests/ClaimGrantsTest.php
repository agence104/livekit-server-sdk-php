<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\AccessToken;
use Agence104\LiveKit\AccessTokenOptions;
use Agence104\LiveKit\AgentGrant;
use Agence104\LiveKit\ClaimGrants;
use Agence104\LiveKit\InferenceGrant;
use Agence104\LiveKit\ObservabilityGrant;
use Agence104\LiveKit\RoomConfiguration;
use Agence104\LiveKit\SIPGrant;
use Agence104\LiveKit\VideoGrant;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use PHPUnit\Framework\TestCase;

/**
 * Test the ClaimGrants class.
 */
class ClaimGrantsTest extends TestCase {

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
   * Tests that the constructor accepts grant objects, arrays and NULL.
   */
  public function testConstructorAcceptsObjectsArraysAndNull(): void {
    $video = (new VideoGrant())->setRoomJoin()->setRoomName('room');
    $config = new RoomConfiguration(['name' => 'room']);
    $grants = new ClaimGrants([
      'videoGrant' => $video,
      'sipGrant' => ['admin' => TRUE],
      'agentGrant' => NULL,
      'inferenceGrant' => new InferenceGrant(),
      'observabilityGrant' => NULL,
      'roomConfig' => $config,
      'kindDetails' => [2 => 'cloud_agent'],
    ]);

    $this->assertSame($video, $grants->getVideoGrant());
    $this->assertTrue($grants->getSipGrant()->isAdmin());
    $this->assertNull($grants->getAgentGrant());
    $this->assertInstanceOf(InferenceGrant::class, $grants->getInferenceGrant());
    $this->assertNull($grants->getObservabilityGrant());
    $this->assertSame($config, $grants->getRoomConfig());
    $this->assertSame(['cloud_agent'], $grants->getKindDetails());
  }

  /**
   * Test that unset claims are omitted entirely.
   */
  public function testUnsetClaimsAreOmitted(): void {
    $this->assertEquals([], (new ClaimGrants())->getData());
  }

  /**
   * Test that a token without a body hash reports NULL rather than failing.
   */
  public function testSha256IsNullWhenAbsent(): void {
    $this->assertNull((new ClaimGrants())->getSha256());
    $this->assertNull((new AccessToken($this->testApiKey, $this->testSecret))->getSha256());
  }

  /**
   * Test that the string "0" is preserved on every scalar claim.
   *
   * A plain array_filter() treats "0" as empty and silently discards it.
   */
  public function testFalsyStringScalarsArePreserved(): void {
    $grants = (new ClaimGrants())
      ->setName('0')
      ->setKind('0')
      ->setMetadata('0')
      ->setSha256('0')
      ->setRoomPreset('0');

    $this->assertEquals([
      'name' => '0',
      'kind' => '0',
      'metadata' => '0',
      'sha256' => '0',
      'roomPreset' => '0',
    ], $grants->getData());
  }

  /**
   * Test that empty strings are dropped.
   */
  public function testEmptyStringsAreDropped(): void {
    $grants = (new ClaimGrants())
      ->setName('')
      ->setKind('')
      ->setMetadata('')
      ->setRoomPreset('');

    $this->assertEquals([], $grants->getData());
  }

  /**
   * Test that empty collections are dropped.
   */
  public function testEmptyCollectionsAreDropped(): void {
    $grants = (new ClaimGrants())
      ->setAttributes([])
      ->setKindDetails([]);

    $this->assertEquals([], $grants->getData());
  }

  /**
   * Test that grants holding no permissions are dropped.
   */
  public function testEmptyGrantObjectsAreDropped(): void {
    $grants = (new ClaimGrants())
      ->setVideoGrant(new VideoGrant())
      ->setSipGrant(new SIPGrant())
      ->setAgentGrant(new AgentGrant())
      ->setInferenceGrant(new InferenceGrant())
      ->setObservabilityGrant(new ObservabilityGrant());

    $this->assertEquals([], $grants->getData());
  }

  /**
   * Test that permissions explicitly set to FALSE survive the filter.
   *
   * Dropping a FALSE permission would let the server fall back to its own
   * default, which is permissive for canPublish, canSubscribe and
   * canPublishData.
   */
  public function testFalsePermissionsArePreserved(): void {
    $videoGrant = (new VideoGrant())
      ->setCanPublish(FALSE)
      ->setCanSubscribe(FALSE)
      ->setCanPublishData(FALSE)
      ->setHidden(FALSE)
      ->setRoomJoin(FALSE);

    $data = (new ClaimGrants())->setVideoGrant($videoGrant)->getData();

    $this->assertEquals([
      'roomJoin' => FALSE,
      'canPublish' => FALSE,
      'canSubscribe' => FALSE,
      'canPublishData' => FALSE,
      'hidden' => FALSE,
    ], $data['video']);
  }

  /**
   * Test that a grant carrying only FALSE values is still emitted.
   */
  public function testGrantWithOnlyFalseValuesIsEmitted(): void {
    $data = (new ClaimGrants())
      ->setSipGrant((new SIPGrant())->setAdmin(FALSE)->setCall(FALSE))
      ->setAgentGrant((new AgentGrant())->setAdmin(FALSE)->setSimulationAdmin(FALSE))
      ->setInferenceGrant((new InferenceGrant())->setPerform(FALSE))
      ->setObservabilityGrant((new ObservabilityGrant())->setWrite(FALSE))
      ->getData();

    $this->assertEquals(['admin' => FALSE, 'call' => FALSE], $data['sip']);
    $this->assertEquals(['admin' => FALSE, 'simulationAdmin' => FALSE], $data['agent']);
    $this->assertEquals(['perform' => FALSE], $data['inference']);
    $this->assertEquals(['write' => FALSE], $data['observability']);
  }

  /**
   * Test that user-defined map values are never filtered.
   *
   * The filter applies to the claim set, not to the contents of an
   * attribute map, so falsy attribute values must survive untouched.
   */
  public function testAttributeMapValuesAreNotFiltered(): void {
    $attributes = [
      'zero' => '0',
      'empty' => '',
      'normal' => 'value',
    ];

    $data = (new ClaimGrants())->setAttributes($attributes)->getData();

    $this->assertEquals($attributes, $data['attributes']);
  }

  /**
   * Test that populated claims keep their expected claim keys.
   */
  public function testGrantClaimKeys(): void {
    $data = (new ClaimGrants())
      ->setVideoGrant((new VideoGrant())->setRoomJoin())
      ->setSipGrant((new SIPGrant())->setCall())
      ->setAgentGrant((new AgentGrant())->setAdmin())
      ->setInferenceGrant((new InferenceGrant())->setPerform())
      ->setObservabilityGrant((new ObservabilityGrant())->setWrite())
      ->getData();

    $this->assertEquals(
      ['video', 'sip', 'agent', 'inference', 'observability'],
      array_keys($data)
    );
  }

  /**
   * Test that a falsy scalar claim reaches the encoded token.
   */
  public function testFalsyScalarClaimReachesTheToken(): void {
    $options = (new AccessTokenOptions())->setIdentity('participant');
    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);
    $token->setMetadata('0');
    $token->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('room'));

    $decoded = JWT::decode(
      $token->toJwt(),
      new Key($this->testSecret, 'HS256')
    );

    $this->assertEquals('0', $decoded->metadata);
  }

  /**
   * Test that a FALSE permission reaches the encoded token.
   */
  public function testFalsePermissionReachesTheToken(): void {
    $options = (new AccessTokenOptions())->setIdentity('participant');
    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);
    $token->setGrant(
      (new VideoGrant())
        ->setRoomJoin()
        ->setRoomName('room')
        ->setCanPublish(FALSE)
    );

    $decoded = JWT::decode(
      $token->toJwt(),
      new Key($this->testSecret, 'HS256')
    );

    $this->assertTrue(property_exists($decoded->video, 'canPublish'));
    $this->assertFalse($decoded->video->canPublish);
  }

  /**
   * Test that a token carrying a falsy claim round-trips through fromJwt().
   */
  public function testFalsyClaimRoundTrip(): void {
    $options = (new AccessTokenOptions())->setIdentity('participant');
    $token = new AccessToken($this->testApiKey, $this->testSecret, $options);
    $token->setMetadata('0');
    $token->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('room'));

    $grants = (new AccessToken($this->testApiKey, $this->testSecret))
      ->fromJwt($token->toJwt());

    $this->assertEquals('0', $grants->getMetadata());
    $this->assertTrue($grants->getVideoGrant()->isRoomJoin());
  }

}
