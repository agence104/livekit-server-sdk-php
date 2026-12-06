<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\WebhookReceiver;
use Firebase\JWT\JWT;
use Livekit\JobStatus;
use Livekit\JobType;
use Livekit\RoomEndReason;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/RunsWithoutDecoderTrait.php';

/**
 * Tests the WebhookReceiver class.
 *
 * Runs without a server. Tokens are signed the way the LiveKit server signs
 * webhooks (protocol webhook/url_notifier.go): an HS256 JWT with the API key
 * as issuer, a five-minute lifetime and the base64 SHA-256 of the body in a
 * `sha256` claim, with no identity or grants. Decoding needs the bcmath or
 * protobuf PHP extension, so those tests are skipped without both; the tests
 * for a missing extension run in a child process without them.
 */
class WebhookReceiverTest extends TestCase {

  use RunsWithoutDecoderTrait;

  /**
   * The API key used to sign the webhooks.
   */
  private string $apiKey = 'webhook-test-key';

  /**
   * The API secret used to sign the webhooks.
   */
  private string $apiSecret = 'webhook-test-secret-webhook-test-secret';

  /**
   * Skips the test when no extension can decode webhook events.
   */
  private function requireDecoder(): void {
    if (!extension_loaded('bcmath') && !extension_loaded('protobuf')) {
      $this->markTestSkipped('Decoding webhook events requires the bcmath or protobuf PHP extension.');
    }
  }

  /**
   * Signs a body the way the LiveKit server does.
   *
   * @param string $body
   *   The raw request body.
   * @param string|null $secret
   *   Optional, the secret to sign with; defaults to the test secret.
   *
   * @return string
   *   The Authorization header value.
   */
  private function sign(string $body, ?string $secret = NULL): string {
    $now = time();
    return JWT::encode([
      'iss' => $this->apiKey,
      'iat' => $now,
      'nbf' => $now,
      'exp' => $now + 300,
      'sha256' => base64_encode(hash('sha256', $body, TRUE)),
    ], $secret ?? $this->apiSecret, 'HS256');
  }

  /**
   * Tests decoding a room_finished event with its end reason.
   */
  public function testRoomFinishedWithEndReason(): void {
    $this->requireDecoder();
    $body = json_encode([
      'event' => 'room_finished',
      'room' => ['sid' => 'RM_abc', 'name' => 'my-room', 'creationTime' => '1700000000'],
      'id' => 'EV_1',
      'createdAt' => '1700000100',
      'roomEndReason' => 'ROOM_END_IDLE_TIMEOUT',
    ]);

    $event = (new WebhookReceiver($this->apiKey, $this->apiSecret))->receive($body, $this->sign($body));

    $this->assertSame('room_finished', $event->getEvent());
    $this->assertSame('my-room', $event->getRoom()->getName());
    $this->assertSame(RoomEndReason::ROOM_END_IDLE_TIMEOUT, $event->getRoomEndReason());
    $this->assertSame(1700000100, (int) $event->getCreatedAt());
  }

  /**
   * Tests decoding an agent_job_started event and its job.
   */
  public function testAgentJobStarted(): void {
    $this->requireDecoder();
    $body = json_encode([
      'event' => 'agent_job_started',
      'job' => [
        'id' => 'AJ_1',
        'agentName' => 'my-agent',
        'type' => 'JT_ROOM',
        'room' => ['name' => 'my-room'],
        'state' => ['status' => 'JS_RUNNING'],
        'attributes' => ['tier' => 'premium'],
      ],
      'id' => 'EV_2',
      'createdAt' => '1700000200',
    ]);

    $event = (new WebhookReceiver($this->apiKey, $this->apiSecret))->receive($body, $this->sign($body));

    $this->assertSame('agent_job_started', $event->getEvent());
    $job = $event->getJob();
    $this->assertSame('AJ_1', $job->getId());
    $this->assertSame('my-agent', $job->getAgentName());
    $this->assertSame(JobType::JT_ROOM, $job->getType());
    $this->assertSame(JobStatus::JS_RUNNING, $job->getState()->getStatus());
    $this->assertSame('premium', $job->getAttributes()['tier']);
  }

  /**
   * Tests that fields from a newer protocol are ignored by default.
   */
  public function testUnknownFieldsAreIgnored(): void {
    $this->requireDecoder();
    $body = json_encode([
      'event' => 'room_started',
      'room' => ['name' => 'my-room', 'fieldFromTheFuture' => 'x'],
      'eventFromTheFuture' => ['nested' => TRUE],
    ]);

    $event = (new WebhookReceiver($this->apiKey, $this->apiSecret))->receive($body, $this->sign($body));

    $this->assertSame('room_started', $event->getEvent());
    $this->assertSame('my-room', $event->getRoom()->getName());
  }

  /**
   * Tests that a body that does not match the signed hash is rejected.
   */
  public function testTamperedBodyIsRejected(): void {
    $body = json_encode(['event' => 'room_started', 'room' => ['name' => 'my-room']]);
    $header = $this->sign($body);

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Sha256 checksum of the body does not match.');
    (new WebhookReceiver($this->apiKey, $this->apiSecret))->receive(str_replace('my-room', 'other-room', $body), $header);
  }

  /**
   * Tests that a token signed with another secret is rejected.
   */
  public function testWrongSecretIsRejected(): void {
    $body = json_encode(['event' => 'room_started']);

    $this->expectException(\Exception::class);
    (new WebhookReceiver($this->apiKey, $this->apiSecret))->receive($body, $this->sign($body, 'another-secret-another-secret-another'));
  }

  /**
   * Tests that a missing Authorization header is rejected.
   */
  public function testMissingAuthHeaderIsRejected(): void {
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Authorization header is empty');
    (new WebhookReceiver($this->apiKey, $this->apiSecret))->receive('{"event":"room_started"}');
  }

  /**
   * Tests that verification can be skipped explicitly.
   */
  public function testSkipAuth(): void {
    $this->requireDecoder();
    $event = (new WebhookReceiver($this->apiKey, $this->apiSecret))
      ->receive('{"event":"room_started"}', NULL, TRUE);

    $this->assertSame('room_started', $event->getEvent());
  }

  /**
   * Tests that a missing decoder extension is reported by name.
   */
  public function testMissingDecoderIsReported(): void {
    $result = $this->runWithoutDecoder('webhook');

    $this->assertSame(\Exception::class, $result['error']);
    $this->assertSame('Decoding webhook events requires the bcmath or protobuf PHP extension.', $result['message']);
  }

  /**
   * Tests that malformed input is not reported as a missing extension.
   */
  public function testMalformedEventIsNotReportedAsMissingDecoder(): void {
    $result = $this->runWithoutDecoder('webhook-malformed');

    $this->assertNotNull($result['error'], 'A malformed event should not decode.');
    $this->assertStringNotContainsString('requires the bcmath or protobuf', $result['message']);
  }

}
