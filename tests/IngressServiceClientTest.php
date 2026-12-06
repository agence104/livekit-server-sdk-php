<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\IngressServiceClient;
use Livekit\IngressInfo;
use Livekit\IngressInput;
use Livekit\ListIngressResponse;
use PHPUnit\Framework\TestCase;

/**
 * Tests the IngressServiceClient class.
 */
class IngressServiceClientTest extends TestCase {

  /**
   * The ingress service client instance.
   */
  private IngressServiceClient $client;

  /**
   * Main room name with participants, created before test execution.
   */
  private string $mainRoom;

  /**
   * IDs of the ingresses created by this test run.
   *
   * @var string[]
   */
  private static array $createdIngressIds = [];

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    $this->mainRoom = getenv('LIVEKIT_TEST_ROOM') ?: 'testRoomParticipants';
    try {
      $this->client = new IngressServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up IngressServiceClient: ' . $e->getMessage());
    }
  }

  /**
   * Tears down the test environment.
   */
  public static function tearDownAfterClass(): void {
    // Only remove the ingresses this test run created, so pointing the suite
    // at a shared project never deletes existing ingresses.
    try {
      $client = new IngressServiceClient();
      foreach (self::$createdIngressIds as $ingressId) {
        try {
          $client->deleteIngress($ingressId);
        }
        catch (\Exception $e) {
          // Already deleted by the test chain.
        }
      }
    }
    catch (\Exception $e) {
    }
    self::$createdIngressIds = [];
    parent::tearDownAfterClass();
  }

  /**
   * Validates if an ingress exists.
   *
   * @param string $ingressId
   *   The ingress ID.
   *
   * @return bool
   *   TRUE if the ingress exists, FALSE otherwise.
   */
  private function validateIngressExists(string $ingressId): bool {
    if (empty($ingressId)) {
      $this->fail('Test Ingress not found!');
      return FALSE;
    }

    return TRUE;
  }

  /**
   * Tests creating an ingress.
   */
  public function testCreateIngress(): string {
    $name = 'testIngress-' . uniqid();
    $participantIdentity = 'ingress-test-user';
    $participantName = 'Ingress Test User';
    $response = $this->client->createIngress(
      IngressInput::RTMP_INPUT,
      $name,
      $this->mainRoom,
      $participantIdentity,
      $participantName,
      participantMetadata: '{"source":"test"}',
    );
    $this->assertInstanceOf(IngressInfo::class, $response);
    $this->assertNotEmpty($response->getIngressId());
    self::$createdIngressIds[] = $response->getIngressId();
    $this->assertNotEmpty($response->getStreamKey());
    $this->assertNotEmpty($response->getUrl());
    $this->assertEquals($name, $response->getName());
    $this->assertEquals($participantIdentity, $response->getParticipantIdentity());
    $this->assertEquals($participantName, $response->getParticipantName());
    $this->assertEquals('{"source":"test"}', $response->getParticipantMetadata());

    return $response->getIngressId();
  }

  /**
   * Tests updating an ingress.
   *
   * @depends testCreateIngress
   */
  public function testUpdateIngress(string $ingressId): void {
    $name = 'testIngress-' . uniqid();
    $participantIdentity = 'ingress-test-user-2';
    $participantName = 'Ingress Test User 2';

    if (!$this->validateIngressExists($ingressId)) {
      return;
    }

    $response = $this->client->updateIngress(
      $ingressId,
      $name,
      '',
      $participantIdentity,
      $participantName,
      participantMetadata: '{"source":"updated"}',
      enabled: FALSE
    );
    $this->assertInstanceOf(IngressInfo::class, $response);
    $this->assertEquals($name, $response->getName());
    $this->assertEquals($participantIdentity, $response->getParticipantIdentity());
    $this->assertEquals($participantName, $response->getParticipantName());
    $this->assertEquals($this->mainRoom, $response->getRoomName());
    $this->assertEquals('{"source":"updated"}', $response->getParticipantMetadata());
    $this->assertTrue($response->hasEnabled());
    $this->assertFalse($response->getEnabled());
  }

  /**
   * Tests that an update leaves the transcoding setting it was not given.
   *
   * A WHIP ingress created without transcoding must keep it disabled when
   * only its name is updated.
   */
  public function testUpdateIngressKeepsTranscodingSetting(): void {
    $created = $this->client->createIngress(
      IngressInput::WHIP_INPUT,
      'testIngress-' . uniqid(),
      $this->mainRoom,
      'ingress-whip-user',
      enableTranscoding: FALSE
    );
    self::$createdIngressIds[] = $created->getIngressId();
    $this->assertFalse($created->getEnableTranscoding());

    $renamed = 'testIngress-' . uniqid();
    $updated = $this->client->updateIngress($created->getIngressId(), $renamed);
    $this->assertEquals($renamed, $updated->getName());
    $this->assertFalse($updated->getEnableTranscoding());

    $this->client->deleteIngress($created->getIngressId());
  }

  /**
   * Tests listing ingresses.
   *
   * @depends testCreateIngress
   */
  public function testListIngress(string $ingressId): void {
    // Filter by ID, so other ingresses in the project do not matter.
    $response = $this->client->listIngress('', $ingressId);
    $this->assertInstanceOf(ListIngressResponse::class, $response);
    $this->assertEquals(1, $response->getItems()->count());
    $this->assertEquals(
      $ingressId,
      $response->getItems()[0]->getIngressId()
    );

    $ids = [];
    foreach ($this->client->listIngress($this->mainRoom)->getItems() as $ingress) {
      $ids[] = $ingress->getIngressId();
    }
    $this->assertContains($ingressId, $ids);
  }

  /**
   * Tests deleting an ingress.
   *
   * @depends testCreateIngress
   */
  public function testDeleteIngress(string $ingressId): void {
    if (!$this->validateIngressExists($ingressId)) {
      return;
    }

    try {
      $response = $this->client->deleteIngress($ingressId);
      $this->assertInstanceOf(IngressInfo::class, $response);
    }
    catch (\Exception $e) {
      $this->fail('Error deleting Ingress: ' . $e->getMessage());
    }
  }

}
