<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\AgentDispatchServiceClient;
use Livekit\AgentDispatch;
use Livekit\ListAgentDispatchResponse;
use PHPUnit\Framework\TestCase;

/**
 * Tests the AgentDispatchServiceClient class.
 */
class AgentDispatchServiceClientTest extends TestCase {

  /**
   * The agent dispatch service client instance.
   */
  private AgentDispatchServiceClient $client;

  /**
   * Main room name with participants, created before test execution.
   */
  private string $mainRoomName;

  /**
   * The agent dispatch IDs created by the tests.
   *
   * @var string[]
   */
  private static array $createdDispatchIds = [];

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    $this->mainRoomName = getenv('LIVEKIT_TEST_ROOM') ?: 'testRoomParticipants';
    try {
      $this->client = new AgentDispatchServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up AgentDispatchServiceClient: ' . $e->getMessage());
    }
  }

  /**
   * Tears down the test environment.
   *
   * Only removes dispatches created by this test run, so pointing the suite
   * at a shared server never wipes existing agent dispatches.
   */
  public static function tearDownAfterClass(): void {
    try {
      $client = new AgentDispatchServiceClient();
      $roomName = getenv('LIVEKIT_TEST_ROOM') ?: 'testRoomParticipants';
      foreach (self::$createdDispatchIds as $dispatchId) {
        try {
          $client->deleteDispatch($dispatchId, $roomName);
        }
        catch (\Exception $e) {
          // Already deleted by the test chain.
        }
      }
    }
    catch (\Exception $e) {
    }
    parent::tearDownAfterClass();
  }

  /**
   * Tests creating an agent dispatch.
   *
   * @return array
   *   An array containing the dispatch ID and room name.
   */
  public function testCreateDispatch(): array {
    $agentName = 'testAgent-' . uniqid();
    $response = $this->client->createDispatch(
      $agentName,
      $this->mainRoomName,
    );
    $this->assertInstanceOf(AgentDispatch::class, $response);
    $this->assertNotEmpty($response->getId());

    self::$createdDispatchIds[] = $response->getId();
    return [
      'id' => $response->getId(),
      'roomName' => $this->mainRoomName,
    ];
  }

  /**
   * Tests getting an agent dispatch by ID.
   *
   * @param array $data
   *   The data from the create test containing dispatch ID and room.
   *
   * @depends testCreateDispatch
   */
  public function testGetDispatch(array $data): void {
    $response = $this->client->getDispatch($data['id'], $data['roomName']);
    $this->assertInstanceOf(AgentDispatch::class, $response);
    $this->assertEquals($data['id'], $response->getId());
  }

  /**
   * Tests listing agent dispatches.
   *
   * @param array $data
   *   The data from the create test containing dispatch ID and room.
   *
   * @depends testCreateDispatch
   */
  public function testListDispatch(array $data): void {
    $response = $this->client->listDispatch($data['roomName']);
    $this->assertInstanceOf(ListAgentDispatchResponse::class, $response);
    $this->assertGreaterThanOrEqual(1, $response->getAgentDispatches()->count());
  }

  /**
   * Tests deleting an agent dispatch.
   *
   * @param array $data
   *   The data from the create test containing dispatch ID and room.
   *
   * @depends testCreateDispatch
   */
  public function testDeleteDispatch(array $data): void {
    if (empty($data['id'])) {
      $this->fail('Test AgentDispatch not found!');
      return;
    }

    try {
      $response = $this->client->deleteDispatch($data['id'], $data['roomName']);
      $this->assertInstanceOf(AgentDispatch::class, $response);
    }
    catch (\Exception $e) {
      $this->fail('Error deleting AgentDispatch: ' . $e->getMessage());
    }
  }

}
