<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\EgressServiceClient;
use Agence104\LiveKit\IngressServiceClient;
use Agence104\LiveKit\RoomServiceClient;
use Livekit\AudioMixing;
use Livekit\EgressInfo;
use Livekit\EgressStatus;
use Livekit\EncodingOptionsPreset;
use Livekit\FileOutput;
use Livekit\IngressInput;
use Livekit\ListEgressRequest;
use Livekit\ListEgressResponse;
use Livekit\Output;
use Livekit\StartEgressRequest;
use Livekit\StreamInfo\Status;
use Livekit\StreamOutput;
use Livekit\StreamProtocol;
use Livekit\TokenPagination;
use Livekit\TrackType;
use Livekit\WebSource;
use Livekit\WebhookConfig;
use PHPUnit\Framework\TestCase;

/**
 * Tests the EgressServiceClient class.
 */
class EgressServiceClientTest extends TestCase {

  /**
   * The egress service client instance.
   */
  private EgressServiceClient $client;

  /**
   * Main room name with participants, created before test execution.
   */
  private string $mainRoom;

  /**
   * The RTMP url to use to test StreamOutput.
   */
  private string $rtmpUrl;

  /**
   * The RTMP url2 to use to test StreamOutput.
   */
  private string $rtmpUrl2;

  /**
   * IDs of the egresses started by this test run.
   *
   * @var string[]
   */
  private static array $startedEgressIds = [];

  /**
   * IDs of the RTMP ingresses created as stream targets by this test run.
   *
   * @var string[]
   */
  private static array $sinkIngressIds = [];

  /**
   * RTMP URLs of the ingresses created as stream targets, two at most.
   *
   * @var string[]
   */
  private static array $sinkUrls = [];

  /**
   * Creates two RTMP ingresses for the stream tests to publish to.
   *
   * Egress runs on the server, so it needs an RTMP target the server can
   * reach. An RTMP ingress on the same server is one, with nothing to host.
   * LIVEKIT_EGRESS_RTMP_URL and LIVEKIT_EGRESS_RTMP_URL2 take precedence.
   */
  public static function setUpBeforeClass(): void {
    parent::setUpBeforeClass();
    if (getenv('LIVEKIT_EGRESS_RTMP_URL') && getenv('LIVEKIT_EGRESS_RTMP_URL2')) {
      return;
    }

    try {
      $client = new IngressServiceClient();
      $suffix = bin2hex(random_bytes(4));
      foreach ([1, 2] as $i) {
        $ingress = $client->createIngress(
          IngressInput::RTMP_INPUT,
          "egress-test-sink-$i-$suffix",
          "egress-test-sink-$suffix",
          "egress-test-sink-$i"
        );
        self::$sinkIngressIds[] = $ingress->getIngressId();
        self::$sinkUrls[] = rtrim($ingress->getUrl(), '/') . '/' . $ingress->getStreamKey();
      }
    }
    catch (\Exception $e) {
      // No server or no ingress support; the stream tests then report the
      // invalid placeholder URLs.
    }
  }

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    $this->mainRoom = getenv('LIVEKIT_TEST_ROOM') ?: 'testRoomParticipants';
    $this->rtmpUrl = getenv('LIVEKIT_EGRESS_RTMP_URL')
      ?: (self::$sinkUrls[0] ?? "rtmp://youtube-url/stream");
    $this->rtmpUrl2 = getenv('LIVEKIT_EGRESS_RTMP_URL2')
      ?: (self::$sinkUrls[1] ?? "rtmp://twitch-url/path");

    try {
      $this->client = new EgressServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up EgressServiceClient: ' . $e->getMessage());
    }
  }

  /**
   * Tears down the test environment.
   */
  public static function tearDownAfterClass(): void {
    // Only stop the egresses this test run started, so pointing the suite at
    // a shared project never stops existing recordings or streams.
    try {
      $client = new EgressServiceClient();
      foreach (self::$startedEgressIds as $egressId) {
        try {
          $client->stopEgress($egressId);
        }
        catch (\Exception $e) {
          // Already stopped by the test.
        }
      }
    }
    catch (\Exception $e) {
    }
    self::$startedEgressIds = [];

    try {
      $client = new IngressServiceClient();
      foreach (self::$sinkIngressIds as $ingressId) {
        try {
          $client->deleteIngress($ingressId);
        }
        catch (\Exception $e) {
        }
      }
    }
    catch (\Exception $e) {
    }
    self::$sinkIngressIds = [];
    self::$sinkUrls = [];

    parent::tearDownAfterClass();
  }

  /**
   * Stops an egress and waits until it has ended.
   *
   * stopEgress() returns while the egress is still ending, and the RTMP
   * server rejects a new publish to a stream that is still live. Tests that
   * reuse an RTMP URL wait here so the next egress can publish to it.
   *
   * @param string $egressId
   *   The egress ID.
   */
  private function stopEgressAndWait(string $egressId): void {
    $this->client->stopEgress($egressId);
    $ended = [
      EgressStatus::EGRESS_COMPLETE,
      EgressStatus::EGRESS_FAILED,
      EgressStatus::EGRESS_ABORTED,
      EgressStatus::EGRESS_LIMIT_REACHED,
    ];
    for ($i = 0; $i < 30; $i++) {
      $items = $this->client->listEgress('', $egressId)->getItems();
      if (count($items) === 0 || in_array($items[0]->getStatus(), $ended, TRUE)) {
        // Give the RTMP server a moment to release the stream.
        sleep(2);
        return;
      }
      sleep(2);
    }
    $this->fail("Egress $egressId did not end within 60 seconds.");
  }

  /**
   * Tests that the unified start and paged list requests can be constructed.
   *
   * Runs without a server.
   */
  public function testRequestConstruction(): void {
    $start = new StartEgressRequest([
      'web' => new WebSource(['url' => 'https://example.com/live']),
      'preset' => EncodingOptionsPreset::H264_720P_30,
      'outputs' => [
        new Output(['file' => new FileOutput(['filepath' => 'rec/live.mp4'])]),
      ],
    ]);
    $this->assertEquals('web', $start->getSource());
    $this->assertEquals('https://example.com/live', $start->getWeb()->getUrl());
    $this->assertEquals('preset', $start->getEncoding());
    $this->assertEquals('rec/live.mp4', $start->getOutputs()[0]->getFile()->getFilepath());

    $list = new ListEgressRequest([
      'room_name' => 'my-room',
      'active' => TRUE,
      'page_token' => new TokenPagination(['token' => 'next']),
    ]);
    $this->assertEquals('next', $list->getPageToken()->getToken());
  }

  /**
   * Tests starting a room composite egress.
   *
   * @return string
   *   The egress ID.
   */
  public function testStartRoomCompositeEgress(): string {
    $output = new StreamOutput([
      'protocol' => StreamProtocol::RTMP,
      'urls' => [$this->rtmpUrl],
    ]);

    $response = $this->client->startRoomCompositeEgress(
      $this->mainRoom,
      'grid',
      $output
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);
    $this->assertEquals($this->mainRoom, $response->getRoomName());

    // Let's sleep for 10 seconds to allow the RTMP connection.
    sleep(10);

    return $response->getEgressId();
  }

  /**
   * Tests starting a room composite egress with audio_mixing parameter.
   */
  public function testStartRoomCompositeEgressWithAudioMixing(): void {
    $output = new StreamOutput([
      'protocol' => StreamProtocol::RTMP,
      'urls' => [$this->rtmpUrl2],
    ]);

    $response = $this->client->startRoomCompositeEgress(
      $this->mainRoom,
      'grid',
      $output,
      NULL,
      TRUE, // audioOnly
      FALSE,
      '',
      AudioMixing::DUAL_CHANNEL_AGENT
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);
    $this->assertEmpty($response->getError());

    // Let's sleep for 5 seconds to allow the RTMP connection.
    sleep(20);

    // Clean up
    $this->stopEgressAndWait($egressId);
  }

  /**
   * Tests starting a room composite egress with webhooks parameter.
   */
  public function testStartRoomCompositeEgressWithWebhooks(): void {
    $output = new StreamOutput([
      'protocol' => StreamProtocol::RTMP,
      'urls' => [$this->rtmpUrl2],
    ]);

    $webhook = new WebhookConfig([
      'url' => 'https://example.com/webhook',
      'signing_key' => 'test-key',
    ]);

    $response = $this->client->startRoomCompositeEgress(
      $this->mainRoom,
      'grid',
      $output,
      NULL,
      FALSE,
      FALSE,
      '',
      AudioMixing::DEFAULT_MIXING,
      [$webhook]
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);
    $this->assertEmpty($response->getError());

    // Let's sleep for 5 seconds to allow the RTMP connection.
    sleep(20);

    // Clean up
    $this->stopEgressAndWait($egressId);
  }

  /**
   * Tests updating the layout of a room composite egress.
   *
   * @depends testStartRoomCompositeEgress
   */
  public function testUpdateLayoutEgress(string $egressId): void {
    $response = $this->client->updateLayout($egressId, 'speaker');
    $this->assertInstanceOf(EgressInfo::class, $response);

    $this->assertEquals(1, $response->getStatus());
    $this->assertEquals($this->mainRoom, $response->getRoomName());
    $this->assertEquals($egressId, $response->getEgressId());

    // Let's sleep for 10 seconds to allow the RTMP stream to update.
    sleep(10);
  }

  /**
   * Tests updating the stream of a room composite egress.
   *
   * @depends testStartRoomCompositeEgress
   */
  public function testUpdateStream(string $egressId): void {
    // Let's add the second url.
    $response = $this->client->updateStream($egressId, [$this->rtmpUrl2]);
    $this->assertInstanceOf(EgressInfo::class, $response);
    // Let's sleep for 10 seconds to allow the RTMP stream to update.
    sleep(10);

    $this->assertEquals("", $response->getError());
    $this->assertTrue($response->hasStream());
    $this->assertEquals(2, $response->getStreamResults()->count());
    // Let's sleep for 10 seconds to allow the RTMP stream to update.
    sleep(10);

    // Let's remove the URL.
    $response = $this->client->updateStream($egressId, [], [$this->rtmpUrl]);
    $this->assertInstanceOf(EgressInfo::class, $response);

    $this->assertEquals("", $response->getError());
    $this->assertEquals(2, $response->getStreamResults()->count());
    $items = $response->getStreamResults();
    $this->assertEquals(Status::FINISHED, $items[0]->getStatus());
    $this->assertEquals(Status::ACTIVE, $items[1]->getStatus());

    // The RTMP server keeps the removed stream until its connection closes;
    // re-adding the URL before then is rejected as "Already publishing", and
    // with the other URL removed in the same call the egress fails.
    sleep(10);

    // Let's re-add the stream URL & remove our test URL.
    $response = $this->client->updateStream($egressId, [$this->rtmpUrl], [$this->rtmpUrl2]);

    $this->assertInstanceOf(EgressInfo::class, $response);
    $this->assertEquals("", $response->getError());
    $this->assertEquals(3, $response->getStreamResults()->count());

    $items = $response->getStreamResults();
    $this->assertEquals(Status::FINISHED, $items[0]->getStatus());
    $this->assertEquals(Status::FINISHED, $items[1]->getStatus());
    $this->assertEquals(Status::ACTIVE, $items[2]->getStatus());

    // Let's sleep for 5 seconds to allow the RTMP stream to update.
    sleep(5);
  }

  /**
   * Tests listing egress instances.
   *
   * @depends testStartRoomCompositeEgress
   */
  public function testListEgress(string $egressId): void {
    $response = $this->client->listEgress($this->mainRoom);
    $this->assertInstanceOf(ListEgressResponse::class, $response);
    $this->assertGreaterThanOrEqual(1, $response->getItems()->count());
    // Let's sleep for 10 seconds to allow the RTMP stream to update.
    sleep(10);

    $response = $this->client->listEgress('', $egressId);
    $this->assertInstanceOf(ListEgressResponse::class, $response);
    $this->assertEquals(1, $response->getItems()->count());
    // Let's sleep for 10 seconds to allow the RTMP stream to update.
    sleep(10);

    // Other egresses may be active in the project; this one must be listed.
    $response = $this->client->listEgress('', '', TRUE);
    $this->assertInstanceOf(ListEgressResponse::class, $response);
    $activeIds = [];
    foreach ($response->getItems() as $egress) {
      $activeIds[] = $egress->getEgressId();
    }
    $this->assertContains($egressId, $activeIds);

    $response = $this->client->listEgress();
    $this->assertInstanceOf(ListEgressResponse::class, $response);
    $this->assertGreaterThanOrEqual(1, $response->getItems()->count());
  }

  /**
   * Tests stopping an egress instance.
   *
   * @depends testStartRoomCompositeEgress
   */
  public function testStopEgress(string $egressId): void {
    try {
      $response = $this->client->stopEgress($egressId);
      $this->assertInstanceOf(EgressInfo::class, $response);
    }
    catch (\Exception $e) {
      $this->fail('Error stopping egress: ' . $e->getMessage());
    }

    // Let's wait for 10 seconds here.
    sleep(10);
  }

  /**
   * Tests starting a web egress.
   */
  public function testStartWebEgress(): void {
    $output = new StreamOutput([
      'protocol' => StreamProtocol::RTMP,
      'urls' => [$this->rtmpUrl2],
    ]);

    $response = $this->client->startWebEgress(
      'https://docs.livekit.io/server/egress',
      $output
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);
    $this->assertEquals("stream", $response->getResult());

    // Let's sleep for 15 seconds to allow the RTMP connection.
    sleep(15);

    $this->stopEgressAndWait($egressId);
  }

  /**
   * Tests starting a web egress with webhooks parameter.
   */
  public function testStartWebEgressWithWebhooks(): void {
    $output = new StreamOutput([
      'protocol' => StreamProtocol::RTMP,
      'urls' => [$this->rtmpUrl2],
    ]);

    $webhook = new WebhookConfig([
      'url' => 'https://example.com/webhook',
      'signing_key' => 'test-key',
    ]);

    $response = $this->client->startWebEgress(
      'https://docs.livekit.io/server/egress',
      $output,
      NULL,
      FALSE,
      FALSE,
      FALSE,
      [$webhook]
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);

    // Let's sleep for 5 seconds to allow the RTMP connection.
    sleep(5);

    $this->stopEgressAndWait($egressId);
  }

  /**
   * Tests starting a track composite egress.
   */
  public function testStartTrackCompositeEgress(): void {
    try {
      $roomClient = new RoomServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up RoomServiceClient: ' . $e->getMessage());
    }
    $videoTrackId = NULL;
    $audioTrackId = NULL;
    $response = $roomClient->listParticipants($this->mainRoom);
    foreach ($response->getParticipants() as $p) {
      if ($p->getIsPublisher()) {
        foreach ($p->getTracks() as $t) {
          if (!$t->getMuted() && !$videoTrackId && $t->getType() === TrackType::VIDEO) {
            $videoTrackId = $t->getSid();
          }
          elseif (!$t->getMuted() && !$audioTrackId && $t->getType() === TrackType::AUDIO) {
            $audioTrackId = $t->getSid();
          }

          if ($videoTrackId && $audioTrackId) {
            break 2;
          }
        }
      }
    }

    if (!$videoTrackId) {
      $this->fail('Video Track not found!');
    }
    elseif (!$audioTrackId) {
      $this->fail('Audio track not found!');
    }

    $output = new StreamOutput([
      'protocol' => StreamProtocol::RTMP,
      'urls' => [$this->rtmpUrl2],
    ]);

    $response = $this->client->startTrackCompositeEgress(
      $this->mainRoom,
      $output,
      $audioTrackId,
      $videoTrackId
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);
    $this->assertEquals($this->mainRoom, $response->getRoomName());
    $this->assertEmpty($response->getError());

    // Lets Sleep for 5 seconds.
    sleep(5);

    // Stop the egress and wait for it to end.
    $this->stopEgressAndWait($egressId);
  }

  /**
   * Tests starting a track composite egress with webhooks parameter.
   */
  public function testStartTrackCompositeEgressWithWebhooks(): void {
    try {
      $roomClient = new RoomServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up RoomServiceClient: ' . $e->getMessage());
    }
    $videoTrackId = NULL;
    $audioTrackId = NULL;
    $response = $roomClient->listParticipants($this->mainRoom);
    foreach ($response->getParticipants() as $p) {
      if ($p->getIsPublisher()) {
        foreach ($p->getTracks() as $t) {
          if (!$t->getMuted() && !$videoTrackId && $t->getType() === TrackType::VIDEO) {
            $videoTrackId = $t->getSid();
          }
          elseif (!$t->getMuted() && !$audioTrackId && $t->getType() === TrackType::AUDIO) {
            $audioTrackId = $t->getSid();
          }

          if ($videoTrackId && $audioTrackId) {
            break 2;
          }
        }
      }
    }

    if (!$videoTrackId || !$audioTrackId) {
      $this->markTestSkipped('Required tracks not found for test');
      return;
    }

    $output = new StreamOutput([
      'protocol' => StreamProtocol::RTMP,
      'urls' => [$this->rtmpUrl2],
    ]);

    $webhook = new WebhookConfig([
      'url' => 'https://example.com/webhook',
      'signing_key' => 'test-key',
    ]);

    $response = $this->client->startTrackCompositeEgress(
      $this->mainRoom,
      $output,
      $audioTrackId,
      $videoTrackId,
      NULL,
      [$webhook]
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);

    // Let's sleep for 5 seconds.
    sleep(5);

    // Stop the egress and wait for it to end.
    $this->stopEgressAndWait($egressId);
  }

  /**
   * Tests starting a track egress.
   * 
   * Note: WebSocket streaming is only available for audio tracks.
   */
  public function testStartTrackEgress(): string {
    try {
      $roomClient = new RoomServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up RoomServiceClient: ' . $e->getMessage());
    }
    $trackId = NULL;
    $response = $roomClient->listParticipants($this->mainRoom);
    foreach ($response->getParticipants() as $p) {
      if ($p->getIsPublisher()) {
        foreach ($p->getTracks() as $t) {
          // WebSocket streaming only works with audio tracks
          if (!$t->getMuted() && $t->getType() === TrackType::AUDIO) {
            $trackId = $t->getSid();
            break 2;
          }
        }
      }
    }

    if (!$trackId) {
      $this->fail('Audio track not found!');
    }

    $response = $this->client->startTrackEgress(
      $this->mainRoom,
      'wss://echo.websocket.org',
      $trackId
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);
    $this->assertEquals($this->mainRoom, $response->getRoomName());
    $this->assertEmpty($response->getError());

    // Let's sleep for 5 seconds to allow the RTMP stream to update.
    sleep(5);

    return $response->getEgressId();
  }

  /**
   * Tests starting a track egress with webhooks parameter.
   * 
   * Note: WebSocket streaming is only available for audio tracks.
   */
  public function testStartTrackEgressWithWebhooks(): void {
    try {
      $roomClient = new RoomServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up RoomServiceClient: ' . $e->getMessage());
    }
    $trackId = NULL;
    $response = $roomClient->listParticipants($this->mainRoom);
    foreach ($response->getParticipants() as $p) {
      if ($p->getIsPublisher()) {
        foreach ($p->getTracks() as $t) {
          // WebSocket streaming only works with audio tracks
          if (!$t->getMuted() && $t->getType() === TrackType::AUDIO) {
            $trackId = $t->getSid();
            break 2;
          }
        }
      }
    }

    if (!$trackId) {
      $this->markTestSkipped('Audio track not found for test');
      return;
    }

    $webhook = new WebhookConfig([
      'url' => 'https://example.com/webhook',
      'signing_key' => 'test-key',
    ]);

    $response = $this->client->startTrackEgress(
      $this->mainRoom,
      'wss://echo.websocket.org',
      $trackId,
      [$webhook]
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);
    $this->assertEquals($this->mainRoom, $response->getRoomName());
    $this->assertEmpty($response->getError());

    // Let's sleep for 5 seconds to allow the RTMP stream to update.
    sleep(5);

    // Clean up
    $this->stopEgressAndWait($egressId);
  }

  /**
   * Tests starting a participant egress.
   */
  public function testStartParticipantEgress(): void {
    try {
      $roomClient = new RoomServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up RoomServiceClient: ' . $e->getMessage());
    }

    $participantIdentity = NULL;
    $response = $roomClient->listParticipants($this->mainRoom);
    foreach ($response->getParticipants() as $p) {
      if ($p->getIsPublisher()) {
        $participantIdentity = $p->getIdentity();
        break;
      }
    }

    if (!$participantIdentity) {
      $this->markTestSkipped('Participant not found for test');
      return;
    }

    $output = new StreamOutput([
      'protocol' => StreamProtocol::RTMP,
      'urls' => [$this->rtmpUrl2],
    ]);

    $response = $this->client->startParticipantEgress(
      $this->mainRoom,
      $participantIdentity,
      $output
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);
    $this->assertEquals($this->mainRoom, $response->getRoomName());
    $this->assertEmpty($response->getError());

    // Let's sleep for 5 seconds.
    sleep(5);

    // Stop the egress and wait for it to end.
    $this->stopEgressAndWait($egressId);
  }

  /**
   * Tests starting a participant egress with screen share and webhooks.
   */
  public function testStartParticipantEgressWithOptions(): void {
    try {
      $roomClient = new RoomServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up RoomServiceClient: ' . $e->getMessage());
    }

    $participantIdentity = NULL;
    $response = $roomClient->listParticipants($this->mainRoom);
    foreach ($response->getParticipants() as $p) {
      if ($p->getIsPublisher()) {
        $participantIdentity = $p->getIdentity();
        break;
      }
    }

    if (!$participantIdentity) {
      $this->markTestSkipped('Participant not found for test');
      return;
    }

    $output = new StreamOutput([
      'protocol' => StreamProtocol::RTMP,
      'urls' => [$this->rtmpUrl2],
    ]);

    $webhook = new WebhookConfig([
      'url' => 'https://example.com/webhook',
      'signing_key' => 'test-key',
    ]);

    $response = $this->client->startParticipantEgress(
      $this->mainRoom,
      $participantIdentity,
      $output,
      NULL,
      TRUE, // screenShare
      [$webhook]
    );

    $this->assertInstanceOf(EgressInfo::class, $response);
    $egressId = $response->getEgressId();
    self::$startedEgressIds[] = $egressId;
    $this->assertNotEmpty($egressId);
    $this->assertEquals($this->mainRoom, $response->getRoomName());

    // Let's sleep for 5 seconds.
    sleep(5);

    // Stop the egress and wait for it to end.
    $this->stopEgressAndWait($egressId);
  }

}
