<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\RoomServiceClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Tests the host and credential handling shared by all service clients.
 *
 * Runs without a server; RoomServiceClient stands in for the abstract base.
 */
class BaseServiceClientTest extends TestCase {

  /**
   * The LIVEKIT_URL value to restore after each test.
   */
  private string|false $savedUrl;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->savedUrl = getenv('LIVEKIT_URL');
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    putenv($this->savedUrl === FALSE ? 'LIVEKIT_URL' : 'LIVEKIT_URL=' . $this->savedUrl);
    putenv('LIVEKIT_HOST');
    parent::tearDown();
  }

  /**
   * Tests that an explicit host is accepted.
   */
  public function testExplicitHost(): void {
    putenv('LIVEKIT_URL');
    $client = new RoomServiceClient('https://arg.example.com', 'key', 'secret');
    $this->assertSame('https://arg.example.com', $this->rpcAddress($client));
  }

  /**
   * Tests that the host falls back to LIVEKIT_URL.
   */
  public function testHostFromEnvironment(): void {
    putenv('LIVEKIT_URL=https://env.example.com');
    $client = new RoomServiceClient(NULL, 'key', 'secret');
    $this->assertSame('https://env.example.com', $this->rpcAddress($client));
  }

  /**
   * Tests that a missing host is rejected up front.
   */
  public function testHostIsRequired(): void {
    putenv('LIVEKIT_URL');
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Host is required.');
    new RoomServiceClient(NULL, 'key', 'secret');
  }

  /**
   * Tests that the removed LIVEKIT_HOST variable is no longer consulted.
   */
  public function testLivekitHostIsIgnored(): void {
    putenv('LIVEKIT_URL');
    putenv('LIVEKIT_HOST=https://legacy.example.com');
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Host is required.');
    new RoomServiceClient(NULL, 'key', 'secret');
  }

  /**
   * Tests that WebSocket URLs are converted to the HTTP(S) API URL.
   *
   * @param string $host
   *   The host given to the client.
   * @param string $expected
   *   The URL the generated client sends requests to.
   *
   * @dataProvider webSocketUrlProvider
   */
  public function testWebSocketUrlIsConverted(string $host, string $expected): void {
    $client = new RoomServiceClient($host, 'key', 'secret');
    $this->assertSame($expected, $this->rpcAddress($client));
  }

  /**
   * Provides hosts and the API URL each one maps to.
   *
   * @return array<string, string[]>
   *   The host and expected URL, keyed by case.
   */
  public static function webSocketUrlProvider(): array {
    return [
      'wss' => ['wss://my-project.livekit.cloud', 'https://my-project.livekit.cloud'],
      'ws' => ['ws://localhost:7880', 'http://localhost:7880'],
      'uppercase scheme' => ['WSS://my-project.livekit.cloud', 'https://my-project.livekit.cloud'],
      'https unchanged' => ['https://my-project.livekit.cloud', 'https://my-project.livekit.cloud'],
    ];
  }

  /**
   * Tests that a given HTTP client sends the requests.
   */
  public function testHttpClientIsUsed(): void {
    $http = new class() implements ClientInterface {

      /**
       * The number of requests sent.
       */
      public int $sent = 0;

      /**
       * {@inheritdoc}
       */
      public function sendRequest(RequestInterface $request): ResponseInterface {
        $this->sent++;
        return new Response(200, ['Content-Type' => 'application/protobuf'], '');
      }

    };

    $client = new RoomServiceClient('https://arg.example.com', 'key', 'secret-secret-secret-secret-secret', $http);
    $client->listRooms();
    $this->assertSame(1, $http->sent);
  }

  /**
   * Returns the URL the client's generated Twirp client sends requests to.
   *
   * @param \Agence104\LiveKit\RoomServiceClient $client
   *   The service client.
   *
   * @return string
   *   The API URL.
   */
  private function rpcAddress(RoomServiceClient $client): string {
    $rpc = (new \ReflectionProperty($client, 'rpc'))->getValue($client);
    return (new \ReflectionProperty($rpc, 'addr'))->getValue($rpc);
  }

  /**
   * Tests that the API key and secret are checked before the host.
   */
  public function testCredentialsAreRequired(): void {
    putenv('LIVEKIT_URL');
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('ApiKey and apiSecret are required.');
    new RoomServiceClient(NULL, '', '');
  }

}
