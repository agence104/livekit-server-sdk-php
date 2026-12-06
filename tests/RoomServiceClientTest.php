<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\RoomAgentDispatch;
use Agence104\LiveKit\RoomConfiguration;
use Agence104\LiveKit\RoomCreateOptions;
use Agence104\LiveKit\RoomServiceClient;
use Livekit\DataPacket\Kind;
use Livekit\DeleteRoomResponse;
use Livekit\ForwardParticipantResponse;
use Livekit\JobRestartPolicy;
use Livekit\ListParticipantsResponse;
use Livekit\MoveParticipantResponse;
use Livekit\MuteRoomTrackResponse;
use Livekit\ParticipantInfo;
use Livekit\ParticipantPermission;
use Livekit\RemoveParticipantResponse;
use Livekit\Room;
use Livekit\RoomEgress;
use Livekit\SendDataResponse;
use Livekit\UpdateSubscriptionsResponse;
use PHPUnit\Framework\TestCase;

/**
 * Tests the RoomServiceClient class.
 */
class RoomServiceClientTest extends TestCase {
  /**
   * The room service client instance.
   */
  private RoomServiceClient $client;

  /**
   * Main room name with participants, created before test execution.
   */
  private string $mainRoom;

  /**
   * Unique room names for test isolation.
   */
  private static string $testCreateRoom;
  private static string $testListRoom;
  private static string $testDeleteRoom;
  private static string $testMetadataRoom;
  private static string $testListPartRoom;
  private static string $testForwardRoom;
  private static string $testMoveRoom;

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    $this->mainRoom = getenv('LIVEKIT_TEST_ROOM') ?: 'testRoomParticipants';
    
    // Generate unique room names if not already set.
    if (empty(self::$testCreateRoom)) {
      $uniqueId = uniqid();
      self::$testCreateRoom = 'testCreateRoom-' . $uniqueId;
      self::$testListRoom = 'testListRoom-' . $uniqueId;
      self::$testDeleteRoom = 'testDeleteRoom-' . $uniqueId;
      self::$testMetadataRoom = 'testMetadataRoom-' . $uniqueId;
      self::$testListPartRoom = 'testListPartRoom-' . $uniqueId;
      self::$testForwardRoom = 'testForwardRoom-' . $uniqueId;
      self::$testMoveRoom = 'testMoveRoom-' . $uniqueId;
    }
    
    try {
      $this->client = new RoomServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up RoomServiceClient: ' . $e->getMessage());
    }
  }

  /**
   * Tears down the test environment.
   */
  public static function tearDownAfterClass(): void {
    try {
      $client = new RoomServiceClient();

      // Rooms CleanUp.
      if (!empty(self::$testCreateRoom)) {
        $client->deleteRoom(self::$testCreateRoom);
      }
      if (!empty(self::$testListRoom)) {
        $client->deleteRoom(self::$testListRoom);
      }
      if (!empty(self::$testDeleteRoom)) {
        $client->deleteRoom(self::$testDeleteRoom);
      }
      if (!empty(self::$testMetadataRoom)) {
        $client->deleteRoom(self::$testMetadataRoom);
      }
      if (!empty(self::$testListPartRoom)) {
        $client->deleteRoom(self::$testListPartRoom);
      }
      if (!empty(self::$testForwardRoom)) {
        $client->deleteRoom(self::$testForwardRoom);
      }
      if (!empty(self::$testMoveRoom)) {
        $client->deleteRoom(self::$testMoveRoom);
      }
    }
    catch (\Exception $e) {
    }
    parent::tearDownAfterClass();
  }

  /**
   * Creates a room.
   *
   * @param string $roomName
   *   The name of the room to create.
   *
   * @return \Livekit\Room
   *   The created room.
   */
  private function createRoom($roomName): Room {
    $opts = (new RoomCreateOptions())
      ->setName($roomName)
      ->setEmptyTimeout(10)
      ->setMaxParticipants(20);
    return $this->client->createRoom($opts);
  }

  /**
   * Tests that RoomCreateOptions requires a name.
   */
  public function testRoomCreateOptionsRequiresName() {
    $opts = (new RoomCreateOptions())->setEmptyTimeout(10);
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('The name of the room is required.');
    $opts->getData();
  }

  /**
   * Tests Room Create Options.
   */
  public function testRoomCreateOptions() {

    // Create a room with snake_case keys.
    $opts = (new RoomCreateOptions([
      'name' => 'my-room',
      'empty_timeout' => 10,
      'max_participants' => 20,
    ]));

    $this->assertEquals([
      'name' => 'my-room',
      'empty_timeout' => 10,
      'max_participants' => 20,
    ], $opts->getData());

    $opts->setName('renamed-room');

    $this->assertEquals([
      'name' => 'renamed-room',
      'empty_timeout' => 10,
      'max_participants' => 20,
    ], $opts->getData());

    // Create a room with camelCase keys.
    $opts = (new RoomCreateOptions([
      'emptyTimeout' => 10,
      'maxParticipants' => 20,
      'name' => 'my-room',
    ]));

    $this->assertEquals([
      'empty_timeout' => 10,
      'max_participants' => 20,
      'name' => 'my-room',
    ], $opts->getData());

    // Create a room egress.
    $egress = new RoomEgress();

    // Test all methods.
    $opts = (new RoomCreateOptions())
      ->setName('my-room')
      ->setEmptyTimeout(10)
      ->setMaxParticipants(20)
      ->setNodeId('my-node')
      ->setMetadata('my-metadata')
      ->setEgress($egress)
      ->setMinPlayoutDelay(10)
      ->setMaxPlayoutDelay(20)
      ->setSyncStreams(TRUE)
      ->setRoomPreset('preset-name')
      ->setDepartureTimeout(30)
      ->setReplayEnabled(TRUE);

    $this->assertEquals('my-room', $opts->getName());
    $this->assertEquals(10, $opts->getEmptyTimeout());
    $this->assertEquals(20, $opts->getMaxParticipants());
    $this->assertEquals('my-node', $opts->getNodeId());
    $this->assertEquals('my-metadata', $opts->getMetadata());
    $this->assertEquals($egress, $opts->getEgress());
    $this->assertEquals(10, $opts->getMinPlayoutDelay());
    $this->assertEquals(20, $opts->getMaxPlayoutDelay());
    $this->assertTrue($opts->getSyncStreams());
    $this->assertEquals('preset-name', $opts->getRoomPreset());
    $this->assertEquals(30, $opts->getDepartureTimeout());
    $this->assertTrue($opts->getReplayEnabled());

    $this->assertEquals([
      'empty_timeout' => 10,
      'max_participants' => 20,
      'name' => 'my-room',
      'node_id' => 'my-node',
      'metadata' => 'my-metadata',
      'egress' => $egress,
      'min_playout_delay' => 10,
      'max_playout_delay' => 20,
      'sync_streams' => TRUE,
      'room_preset' => 'preset-name',
      'departure_timeout' => 30,
      'replay_enabled' => TRUE,
    ], $opts->getData());

    // Test with agent dispatch configuration
    $agent1 = (new RoomAgentDispatch())
      ->setAgentName('transcription-agent')
      ->setMetadata('transcription metadata');
    
    $agent2 = (new RoomAgentDispatch())
      ->setAgentName('moderation-agent');

    $roomConfig = (new RoomConfiguration())
      ->setName('agent-room')
      ->setEmptyTimeout(300)
      ->setMaxParticipants(20)
      ->setAgents([$agent1, $agent2]);

    $this->assertEquals('agent-room', $roomConfig->getName());
    $this->assertCount(2, $roomConfig->getAgents());
    
    // RoomConfiguration feeds the JWT roomConfig claim as JSON, whose
    // canonical (protojson) form uses camelCase keys — unlike
    // RoomCreateOptions, which feeds a snake_case protobuf request.
    $configData = $roomConfig->getData();
    $this->assertArrayHasKey('agents', $configData);
    $this->assertCount(2, $configData['agents']);
    $this->assertEquals('transcription-agent', $configData['agents'][0]['agentName']);
    $this->assertEquals('transcription metadata', $configData['agents'][0]['metadata']);
    $this->assertEquals('moderation-agent', $configData['agents'][1]['agentName']);

    // setAgents() must normalize raw arrays like the constructor does, so
    // getData() never crashes on array agents.
    $roomConfig->setAgents([['agentName' => 'raw-config-agent']]);
    $this->assertInstanceOf(RoomAgentDispatch::class, $roomConfig->getAgents()[0]);
    $this->assertEquals('raw-config-agent', $roomConfig->getData()['agents'][0]['agentName']);

    // Test roomPreset
    $opts = (new RoomCreateOptions())
      ->setName('preset-room')
      ->setRoomPreset('my-preset');
    $this->assertEquals('my-preset', $opts->getRoomPreset());
    $data = $opts->getData();
    $this->assertArrayHasKey('room_preset', $data);
    $this->assertEquals('my-preset', $data['room_preset']);

    // Test departureTimeout
    $opts = (new RoomCreateOptions())
      ->setName('departure-room')
      ->setDepartureTimeout(60);
    $this->assertEquals(60, $opts->getDepartureTimeout());
    $data = $opts->getData();
    $this->assertArrayHasKey('departure_timeout', $data);
    $this->assertEquals(60, $data['departure_timeout']);

    // Test replayEnabled
    $opts = (new RoomCreateOptions())
      ->setName('replay-room')
      ->setReplayEnabled(TRUE);
    $this->assertTrue($opts->getReplayEnabled());
    $data = $opts->getData();
    $this->assertArrayHasKey('replay_enabled', $data);
    $this->assertTrue($data['replay_enabled']);

    $opts->setReplayEnabled(FALSE);
    $this->assertFalse($opts->getReplayEnabled());
    $data = $opts->getData();
    $this->assertFalse($data['replay_enabled']);

    // Test agents array
    $agent1 = (new RoomAgentDispatch())
      ->setAgentName('agent-1')
      ->setMetadata('metadata-1');
    $agent2 = (new RoomAgentDispatch())
      ->setAgentName('agent-2');

    $opts = (new RoomCreateOptions())
      ->setName('agents-room')
      ->setAgents([$agent1, $agent2]);
    
    $this->assertCount(2, $opts->getAgents());
    $this->assertEquals('agent-1', $opts->getAgents()[0]->getAgentName());
    $this->assertEquals('metadata-1', $opts->getAgents()[0]->getMetadata());
    $this->assertEquals('agent-2', $opts->getAgents()[1]->getAgentName());

    // Agents are emitted as protobuf RoomAgentDispatch messages, since the
    // CreateRoomRequest agents field rejects plain arrays.
    $data = $opts->getData();
    $this->assertArrayHasKey('agents', $data);
    $this->assertCount(2, $data['agents']);
    $this->assertInstanceOf(\Livekit\RoomAgentDispatch::class, $data['agents'][0]);
    $this->assertEquals('agent-1', $data['agents'][0]->getAgentName());
    $this->assertEquals('metadata-1', $data['agents'][0]->getMetadata());
    $this->assertEquals('agent-2', $data['agents'][1]->getAgentName());

    // The full getData output must construct a valid create-room request.
    $request = new \Livekit\CreateRoomRequest($data);
    $this->assertEquals('agent-1', $request->getAgents()[0]->getAgentName());

    // Test with snake_case keys in constructor
    $opts = (new RoomCreateOptions([
      'name' => 'snake-room',
      'room_preset' => 'preset-snake',
      'departure_timeout' => 45,
      'replay_enabled' => TRUE,
    ]));
    $this->assertEquals('preset-snake', $opts->getRoomPreset());
    $this->assertEquals(45, $opts->getDepartureTimeout());
    $this->assertTrue($opts->getReplayEnabled());

    // Test with camelCase keys in constructor
    $opts = (new RoomCreateOptions([
      'name' => 'camel-room',
      'roomPreset' => 'preset-camel',
      'departureTimeout' => 90,
      'replayEnabled' => FALSE,
    ]));
    $this->assertEquals('preset-camel', $opts->getRoomPreset());
    $this->assertEquals(90, $opts->getDepartureTimeout());
    $this->assertFalse($opts->getReplayEnabled());

    // Agents passed as raw snake_case arrays through the constructor must
    // round-trip into protobuf messages (regression for the top-level-only
    // key conversion).
    $opts = (new RoomCreateOptions([
      'name' => 'raw-agents-room',
      'agents' => [
        ['agent_name' => 'raw-agent-1', 'metadata' => 'meta-1'],
      ],
    ]));
    $data = $opts->getData();
    $this->assertEquals('raw-agent-1', $data['agents'][0]->getAgentName());
    $this->assertEquals('meta-1', $data['agents'][0]->getMetadata());
    $request = new \Livekit\CreateRoomRequest($data);
    $this->assertEquals('raw-agent-1', $request->getAgents()[0]->getAgentName());

    // Agents passed as raw camelCase arrays must produce the same output.
    $opts = (new RoomCreateOptions([
      'name' => 'raw-agents-room',
      'agents' => [
        ['agentName' => 'raw-agent-2'],
      ],
    ]));
    $data = $opts->getData();
    $this->assertEquals('raw-agent-2', $data['agents'][0]->getAgentName());
    $request = new \Livekit\CreateRoomRequest($data);
    $this->assertEquals('raw-agent-2', $request->getAgents()[0]->getAgentName());
  }

  /**
   * Tests that room tags survive RoomCreateOptions::getData() untouched.
   */
  public function testRoomCreateOptionsTags() {
    $opts = (new RoomCreateOptions())
      ->setName('tagged-room')
      ->setTags(['myTag' => 'value', 'other_tag' => 'v2']);
    $this->assertEquals(['myTag' => 'value', 'other_tag' => 'v2'], $opts->getTags());

    // Tag keys are user-defined and must not be snake_cased.
    $data = $opts->getData();
    $this->assertEquals(['myTag' => 'value', 'other_tag' => 'v2'], $data['tags']);
    $request = new \Livekit\CreateRoomRequest($data);
    $this->assertEquals('value', $request->getTags()['myTag']);

    // Snake_case constructor keys work too.
    $opts = new RoomCreateOptions(['name' => 'tagged-room', 'tags' => ['keepMe' => '1']]);
    $this->assertEquals(['keepMe' => '1'], $opts->getData()['tags']);
  }

  /**
   * Tests the restart policy, deployment and attributes of agent dispatches.
   */
  public function testRoomAgentDispatchFields() {
    $agent = (new RoomAgentDispatch())
      ->setAgentName('my-agent')
      ->setMetadata('meta')
      ->setRestartPolicy(JobRestartPolicy::JRP_NEVER)
      ->setDeployment('prod')
      ->setAttributes(['myKey' => 'value']);
    $this->assertEquals(JobRestartPolicy::JRP_NEVER, $agent->getRestartPolicy());
    $this->assertEquals('prod', $agent->getDeployment());
    $this->assertEquals(['myKey' => 'value'], $agent->getAttributes());

    // getData() keeps camelCase keys and user-defined attribute keys.
    $this->assertEquals([
      'agentName' => 'my-agent',
      'metadata' => 'meta',
      'restartPolicy' => JobRestartPolicy::JRP_NEVER,
      'deployment' => 'prod',
      'attributes' => ['myKey' => 'value'],
    ], $agent->getData());

    // Snake_case constructor keys are accepted; attribute keys are untouched.
    $fromArray = new RoomAgentDispatch([
      'agent_name' => 'raw-agent',
      'restart_policy' => JobRestartPolicy::JRP_NEVER,
      'deployment' => 'staging',
      'attributes' => ['keep_my_case' => 'v'],
    ]);
    $this->assertEquals('raw-agent', $fromArray->getAgentName());
    $this->assertEquals(JobRestartPolicy::JRP_NEVER, $fromArray->getRestartPolicy());
    $this->assertEquals('staging', $fromArray->getDeployment());
    $this->assertEquals(['keep_my_case' => 'v'], $fromArray->getAttributes());

    // An empty attribute map is dropped, so it never encodes as a JSON list.
    $this->assertArrayNotHasKey('attributes', (new RoomAgentDispatch(['attributes' => []]))->getData());

    // The fields reach the protobuf create-room request.
    $opts = (new RoomCreateOptions())->setName('agent-room')->setAgents([$agent]);
    $request = new \Livekit\CreateRoomRequest($opts->getData());
    $dispatch = $request->getAgents()[0];
    $this->assertEquals(JobRestartPolicy::JRP_NEVER, $dispatch->getRestartPolicy());
    $this->assertEquals('prod', $dispatch->getDeployment());
    $this->assertEquals('value', $dispatch->getAttributes()['myKey']);

    // And they survive conversion back from a protobuf message.
    $config = (new RoomConfiguration())->setAgents([$dispatch]);
    $converted = $config->getAgents()[0];
    $this->assertInstanceOf(RoomAgentDispatch::class, $converted);
    $this->assertEquals(JobRestartPolicy::JRP_NEVER, $converted->getRestartPolicy());
    $this->assertEquals('prod', $converted->getDeployment());
    $this->assertEquals(['myKey' => 'value'], $converted->getAttributes());
  }

  /**
   * Tests the metadata, egress and tags of a token room configuration.
   */
  public function testRoomConfigurationMetadataEgressTags() {
    $egress = new RoomEgress([
      'room' => new \Livekit\RoomCompositeEgressRequest([
        'file_outputs' => [new \Livekit\EncodedFileOutput(['filepath' => 'recordings/{room_name}.mp4'])],
      ]),
    ]);
    $config = (new RoomConfiguration())
      ->setName('configured-room')
      ->setMetadata('room metadata')
      ->setEgress($egress)
      ->setTags(['myTag' => 'value']);
    $this->assertEquals('room metadata', $config->getMetadata());
    $this->assertSame($egress, $config->getEgress());
    $this->assertEquals(['myTag' => 'value'], $config->getTags());

    // The claim carries protojson: camelCase keys, tags untouched and the
    // egress as decoded JSON objects.
    $data = $config->getData();
    $this->assertEquals('room metadata', $data['metadata']);
    $this->assertEquals(['myTag' => 'value'], $data['tags']);
    $this->assertEquals('recordings/{room_name}.mp4', $data['egress']->room->fileOutputs[0]->filepath);

    // Rebuilding from the decoded claim restores the objects.
    $rebuilt = new RoomConfiguration(json_decode(json_encode($data), TRUE));
    $this->assertEquals('room metadata', $rebuilt->getMetadata());
    $this->assertEquals(['myTag' => 'value'], $rebuilt->getTags());
    $this->assertInstanceOf(RoomEgress::class, $rebuilt->getEgress());
    $this->assertEquals('recordings/{room_name}.mp4', $rebuilt->getEgress()->getRoom()->getFileOutputs()[0]->getFilepath());

    // Empty maps and an empty egress are omitted from the claim.
    $empty = (new RoomConfiguration())->setTags([])->setEgress(new RoomEgress());
    $this->assertEquals([], $empty->getData());
  }

  /**
   * Tests that the RPC and removal requests accept the wrapper's fields.
   *
   * Runs without a server.
   */
  public function testRequestConstruction() {
    $rpc = new \Livekit\PerformRpcRequest([
      'room' => 'my-room',
      'destination_identity' => 'callee',
      'method' => 'greet',
      'payload' => '{"name":"Ada"}',
      'response_timeout_ms' => 5000,
    ]);
    $this->assertEquals('greet', $rpc->getMethod());
    $this->assertEquals(5000, $rpc->getResponseTimeoutMs());

    $remove = new \Livekit\RoomParticipantIdentity([
      'room' => 'my-room',
      'identity' => 'someone',
      'revoke_token_ts' => 1700000000,
    ]);
    $this->assertEquals(1700000000, $remove->getRevokeTokenTs());
  }

  /**
   * Tests creating a room.
   */
  public function testCreateRoom() {
    $roomName = self::$testCreateRoom;
    $response = $this->createRoom($roomName);

    $this->assertEquals($roomName, $response->getName());
  }

  /**
   * Tests listing rooms.
   */
  public function testListRooms() {
    // Let's create another room.
    $roomName = self::$testListRoom;
    $this->createRoom($roomName);

    // Let's wait for 5 seconds here.
    sleep(5);

    $response = $this->client->listRooms();
    $this->assertGreaterThanOrEqual(2, $response->getRooms()->count());

    $response = $this->client->listRooms([$roomName]);
    $this->assertEquals(1, $response->getRooms()->count());
  }

  /**
   * Tests deleting a room.
   */
  public function testDeleteRoom() {
    $roomName = self::$testDeleteRoom;
    $room = $this->createRoom($roomName);
    $this->assertEquals($roomName, $room->getName());

    $response = $this->client->deleteRoom($roomName);
    $this->assertInstanceOf(DeleteRoomResponse::class, $response);

    $response = $this->client->listRooms([$roomName]);
    $this->assertEquals(0, $response->getRooms()->count());
  }

  /**
   * Tests updating a room's metadata.
   */
  public function testUpdateRoomMetadata() {
    $roomName = self::$testMetadataRoom;
    $this->createRoom($roomName);

    $metadata = '{"testKey": "testValue"}';
    $response = $this->client->listRooms([$roomName]);
    $rooms = $response->getRooms();
    if ($rooms->count() < 1) {
      $this->fail("Could not find $roomName.");
    }
    $room = $rooms[0];
    $this->assertEquals('', $room->getMetadata());

    $room = $this->client->updateRoomMetadata($roomName, $metadata);
    $this->assertInstanceOf(Room::class, $room);
    $this->assertEquals($metadata, $room->getMetadata());

    // Clean up.
    $this->client->deleteRoom($roomName);
  }

  /**
   * Tests listing participants.
   */
  public function testListParticipants() {
    $roomName = self::$testListPartRoom;
    $this->createRoom($roomName);

    $response = $this->client->listParticipants($roomName);
    $this->assertInstanceOf(ListParticipantsResponse::class, $response);
    $this->assertEquals(0, $response->getParticipants()->count());

    $response = $this->client->listParticipants($this->mainRoom);
    $this->assertGreaterThanOrEqual(5, $response->getParticipants()->count());

    // Clean up.
    $this->client->deleteRoom($roomName);
  }

  /**
   * Tests getting a participant.
   */
  public function testGetParticipant() {
    $response = $this->client->listParticipants($this->mainRoom);
    $participant = $response->getParticipants()[0];
    $identity = $participant->getIdentity();

    $response = $this->client->getParticipant($this->mainRoom, $identity);
    $this->assertInstanceOf(ParticipantInfo::class, $response);
    $this->assertEquals($identity, $response->getIdentity());
  }

  /**
   * Tests removing a participant.
   */
  public function testRemoveParticipant() {
    $response = $this->client->listParticipants($this->mainRoom);
    $participant = $response->getParticipants()[1];
    $identity = $participant->getIdentity();

    $response = $this->client->removeParticipant($this->mainRoom, $identity);
    $this->assertInstanceOf(RemoveParticipantResponse::class, $response);

    $error = "";
    try {
      $this->client->getParticipant($this->mainRoom, $identity);
    }
    catch (\Exception $e) {
      $error = $e->getMessage();
    }
    $this->assertEquals("participant does not exist", $error);
  }

  /**
   * Tests forwarding a participant.
   */
  public function testForwardParticipant() {
    $roomName = self::$testForwardRoom;
    $this->createRoom($roomName);

    $response = $this->client->listParticipants($this->mainRoom);
    $participant = $response->getParticipants()[0];
    $identity = $participant->getIdentity();

    $response = $this->client->forwardParticipant($this->mainRoom, $identity, $roomName);
    $this->assertInstanceOf(ForwardParticipantResponse::class, $response);

    $response = $this->client->listParticipants($roomName);
    $this->assertEquals(1, $response->getParticipants()->count());
    $this->assertEquals($identity, $response->getParticipants()[0]->getIdentity());

    // Clean up.
    $this->client->deleteRoom($roomName);
  }

  /**
   * Tests moving a participant.
   */
  public function testMoveParticipant() {
    $roomName = self::$testMoveRoom;
    $this->createRoom($roomName);

    $response = $this->client->listParticipants($this->mainRoom);
    $participant = $response->getParticipants()[0];
    $identity = $participant->getIdentity();

    $response = $this->client->moveParticipant($this->mainRoom, $identity, $roomName);
    $this->assertInstanceOf(MoveParticipantResponse::class, $response);

    $response = $this->client->listParticipants($roomName);
    $this->assertEquals(1, $response->getParticipants()->count());
    $this->assertEquals($identity, $response->getParticipants()[0]->getIdentity());

    // Clean up.
    $this->client->deleteRoom($roomName);
  }

  /**
   * Tests muting a published track.
   */
  public function testMutePublishedTrack() {
    $response = $this->client->listParticipants($this->mainRoom);
    $track = NULL;
    $identity = NULL;

    foreach ($response->getParticipants() as $p) {
      if ($p->getIsPublisher()) {
        foreach ($p->getTracks() as $t) {
          if (!$t->getMuted()) {
            $participant = $p;
            $identity = $participant->getIdentity();
            $track = $p->getTracks()[0];
            break 2;
          }
        }
        break;
      }
    }

    if (!$track) {
      $this->fail("Unable to test. No published track found!");
      return;
    }

    $sid = $track->getSid();
    $this->assertFalse($track->getMuted());

    $response = $this->client->mutePublishedTrack($this->mainRoom, $identity, $sid, TRUE);
    $this->assertInstanceOf(MuteRoomTrackResponse::class, $response);
    $this->assertTrue($response->getTrack()->getMuted());

    $response = $this->client->mutePublishedTrack($this->mainRoom, $identity, $sid, FALSE);
    $this->assertFalse($response->getTrack()->getMuted());
  }

  /**
   * Tests updating a participant.
   */
  public function testUpdateParticipant() {
    $response = $this->client->listParticipants($this->mainRoom);
    $participant = $response->getParticipants()[2];
    $identity = $participant->getIdentity();
    $perm = $participant->getPermission();

    $this->assertEquals("", $participant->getMetadata());
    $this->assertTrue($perm->getCanPublishData());
    $this->assertTrue($perm->getCanSubscribe());
    $this->assertFalse($perm->getCanUpdateMetadata());

    $metadata = '{value: test}';
    $permission = new ParticipantPermission();
    $permission->setCanPublishData(FALSE);
    $permission->setCanSubscribe(FALSE);
    $permission->setCanUpdateMetadata(TRUE);

    $name = 'new-name';
    $attributes = [
      'attribute1-key' => 'attribute1-value',
      'attribute2-key' => 'attribute2-value',
    ];

    $participant = $this->client->updateParticipant($this->mainRoom, $identity, $metadata, $permission, $name, $attributes);
    $perm = $participant->getPermission();

    $this->assertInstanceOf(ParticipantInfo::class, $participant);
    $this->assertEquals($metadata, $participant->getMetadata());
    $this->assertFalse($perm->getCanPublishData());
    $this->assertFalse($perm->getCanSubscribe());
    $this->assertTrue($perm->getCanUpdateMetadata());
    $this->assertEquals($name, $participant->getName());
    // The server adds its own attributes under the reserved "lk." prefix
    // (e.g. lk.rtc.joinRequestTime), so compare only the ones we set.
    $actualAttributes = array_filter(
      iterator_to_array($participant->getAttributes()),
      fn ($key) => !str_starts_with($key, 'lk.'),
      ARRAY_FILTER_USE_KEY
    );
    $this->assertEquals($attributes, $actualAttributes);

    $name = 'new-name-2';
    $participant = $this->client->updateParticipant($this->mainRoom, $identity, NULL, NULL, $name);
    $this->assertEquals($name, $participant->getName());
  }

  /**
   * Tests updating subscriptions.
   */
  public function testUpdateSubscriptions() {
    $response = $this->client->listParticipants($this->mainRoom);
    $publisherTrack = NULL;
    $participant = NULL;
    foreach ($response->getParticipants() as $p) {
      if ($p->getIsPublisher() && !$publisherTrack) {
        foreach ($p->getTracks() as $t) {
          if (!$t->getMuted()) {
            $participant = $p;
            $identity = $participant->getIdentity();
            $publisherTrack = $p->getTracks()[0];
            break;
          }
        }
        break;
      }
      elseif (!$p->getIsPublisher() && !$participant) {
        $participant = $p;
      }

      if ($publisherTrack && $participant) {
        break;
      }
    }

    if (!$publisherTrack || !$participant) {
      $this->fail('Missing Publisher Track or participant');
    }

    $response = $this->client->updateSubscriptions(
      $this->mainRoom,
      $participant->getIdentity(),
      [$publisherTrack->getSid()],
      FALSE
    );
    $this->assertInstanceOf(UpdateSubscriptionsResponse::class, $response);
  }

  /**
   * Tests sending data.
   */
  public function testSendData() {
    $data = 'sampleData';
    $response = $this->client->sendData($this->mainRoom, $data, Kind::RELIABLE, []);
    $this->assertInstanceOf(SendDataResponse::class, $response);

    // Send data to a specific topic.
    $response = $this->client->sendData($this->mainRoom, $data, Kind::RELIABLE, [], 'testTopic');
    $this->assertInstanceOf(SendDataResponse::class, $response);

    // Send data to a specific participant.
    $response = $this->client->listParticipants($this->mainRoom);
    $participant = $response->getParticipants()[0];
    $response = $this->client->sendData($this->mainRoom, $data, Kind::RELIABLE, [$participant->getIdentity()]);
    $this->assertInstanceOf(SendDataResponse::class, $response);
  }

}
