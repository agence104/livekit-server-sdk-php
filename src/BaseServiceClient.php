<?php

namespace Agence104\LiveKit;

use Livekit\TokenPagination;
use Psr\Http\Client\ClientInterface;
use Twirp\Context;

/**
 * Base class for all LiveKit service clients.
 */
abstract class BaseServiceClient {

  /**
   * The hostname including protocol, can be set in env var LIVEKIT_URL.
   */
  protected string $host;

  /**
   * The API Key, can be set in env var LIVEKIT_API_KEY.
   */
  protected string $apiKey;

  /**
   * The API Secret, can be set in env var LIVEKIT_API_SECRET.
   */
  protected string $apiSecret;

  /**
   * The PSR-18 HTTP client sending the requests; NULL to discover one.
   */
  protected ?ClientInterface $httpClient = NULL;

  /**
   * BaseServiceClient Class Constructor.
   *
   * @param string|null $host
   *   The hostname including protocol, i.e. 'https://cluster.livekit.io',
   *   can be set in env var LIVEKIT_URL. A ws:// or wss:// URL is accepted
   *   and converted to http:// or https://.
   * @param string|null $apiKey
   *   The API Key, can be set in env var LIVEKIT_API_KEY.
   * @param string|null $apiSecret
   *   The API Secret, can be set in env var LIVEKIT_API_SECRET.
   * @param \Psr\Http\Client\ClientInterface|null $httpClient
   *   Optional, the PSR-18 HTTP client sending the requests, e.g. a Guzzle
   *   client configured with timeouts or a proxy. By default one is
   *   discovered among the installed packages.
   *
   * @throws \Exception
   */
  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL, ?ClientInterface $httpClient = NULL) {
    $host = $host ?? getenv('LIVEKIT_URL');
    $apiKey = $apiKey ?? getenv('LIVEKIT_API_KEY');
    $apiSecret = $apiSecret ?? getenv('LIVEKIT_API_SECRET');

    if (!$apiKey || !$apiSecret) {
      throw new \Exception('ApiKey and apiSecret are required.');
    }

    if (!$host) {
      throw new \Exception('Host is required.');
    }

    // The API is served over HTTP(S) on the same host as the WebSocket URL.
    $this->host = preg_replace_callback(
      '#^ws(s?)://#i',
      fn(array $match) => 'http' . strtolower($match[1]) . '://',
      $host
    );
    $this->apiKey = $apiKey;
    $this->apiSecret = $apiSecret;
    $this->httpClient = $httpClient;
  }

  /**
   * Fetches the authorization header to be passed in the request.
   *
   * @param \Agence104\LiveKit\VideoGrant|null $videoGrant
   *   The grants to apply on the AccessToken.
   * @param \Agence104\LiveKit\SIPGrant|null $sipGrant
   *   The SIP grants to apply on the AccessToken.
   * @param \Agence104\LiveKit\AgentGrant|null $agentGrant
   *   The Agent grants to apply on the AccessToken.
   *
   * @return array
   *   The authorization header values.
   *
   * @throws \Exception
   *   When the access token cannot be generated.
   */
  protected function authHeader(
    ?VideoGrant $videoGrant = NULL,
    ?SIPGrant $sipGrant = NULL,
    ?AgentGrant $agentGrant = NULL
  ): array {
    $tokenOptions = (new AccessTokenOptions())
      // 10 minutes.
      ->setTtl(10 * 60);

    $accessToken = (new AccessToken($this->apiKey, $this->apiSecret))
      ->init($tokenOptions);

    if ($videoGrant) {
      $accessToken->setGrant($videoGrant);
    }

    if ($sipGrant) {
      $accessToken->setSipGrant($sipGrant);
    }

    if ($agentGrant) {
      $accessToken->setAgentGrant($agentGrant);
    }

    return Context::withHttpRequestHeaders([], [
      "Authorization" => "Bearer " . $accessToken->toJwt(),
    ]);
  }

  /**
   * Generates the auth header for administering one room.
   *
   * @param string $roomName
   *   The room the grant is scoped to.
   *
   * @return array
   *   The authorization context.
   *
   * @throws \Exception
   *   When the access token cannot be generated.
   */
  protected function roomAdminAuthHeader(string $roomName): array {
    return $this->authHeader((new VideoGrant())->setRoomAdmin()->setRoomName($roomName));
  }

  /**
   * Generates the auth header for SIP admin operations.
   *
   * @return array
   *   The authorization context.
   *
   * @throws \Exception
   *   When the access token cannot be generated.
   */
  protected function sipAdminAuthHeader(): array {
    return $this->authHeader(sipGrant: (new SIPGrant())->setAdmin());
  }

  /**
   * Add a page token to list request parameters.
   *
   * @param array $params
   *   The request parameters.
   * @param string $pageToken
   *   The page token from a previous response; empty for the first page.
   *
   * @return array
   *   The parameters, with the page token when one is given.
   */
  protected function withPageToken(array $params, string $pageToken): array {
    if ($pageToken !== '') {
      $params['page_token'] = new TokenPagination(['token' => $pageToken]);
    }
    return $params;
  }

}
