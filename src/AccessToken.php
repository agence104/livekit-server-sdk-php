<?php

namespace Agence104\LiveKit;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Generates an AccessToken for the LiveKit server.
 */
class AccessToken {

  /**
   * The API Key.
   */
  protected string $apiKey;

  /**
   * The API Secret.
   */
  protected string $apiSecret;

  /**
   * The Access Token Grants.
   */
  protected ClaimGrants $grants;

  /**
   * The Access Token Identity.
   */
  protected ?string $identity = NULL;

  /**
   * The Time to live of the token. Defaults to 6 hours.
   */
  protected int $ttl = 6 * 60 * 60;

  /**
   * Whether the room configuration may carry sensitive credentials.
   */
  protected bool $allowSensitiveCredentials = FALSE;

  /**
   * AccessToken Constructor.
   *
   * @param string|null $apiKey
   *   The LiveKit API Key, can be set in env LIVEKIT_API_KEY.
   * @param string|null $apiSecret
   *   The LiveKit API Secret Key, can be set in env LIVEKIT_API_SECRET.
   * @param \Agence104\LiveKit\AccessTokenOptions|null $options
   *   The AccessTokenOptions object.
   *
   * @throws \Exception
   */
  public function __construct(?string $apiKey = NULL, ?string $apiSecret = NULL, ?AccessTokenOptions $options = NULL) {
    $apiKey = $apiKey ?? getenv('LIVEKIT_API_KEY');
    $apiSecret = $apiSecret ?? getenv('LIVEKIT_API_SECRET');

    if (!$apiKey || !$apiSecret) {
      throw new \Exception('ApiKey and apiSecret are required.');
    }

    $this->apiKey = $apiKey;
    $this->apiSecret = $apiSecret;
    $this->grants = new ClaimGrants();

    if ($options) {
      $this->init($options);
    }
  }

  /**
   * Initialize the AccessToken.
   *
   * @param \Agence104\LiveKit\AccessTokenOptions $options
   *   List of options.
   *
   * @return $this
   */
  public function init(AccessTokenOptions $options): self {
    // Skip unset and empty values, as 1.x did, so a later init() never
    // erases an earlier value; compare explicitly rather than by
    // truthiness, so meaningful falsy values such as "0" reach the token.
    if (($identity = $options->getIdentity()) !== NULL && $identity !== '') {
      $this->identity = $identity;
    }

    if ($ttl = $options->getTtl()) {
      $this->ttl = $ttl;
    }

    if (($metadata = $options->getMetadata()) !== NULL && $metadata !== '') {
      $this->grants->setMetadata($metadata);
    }

    if (($attributes = $options->getAttributes()) !== NULL && $attributes !== []) {
      $this->grants->setAttributes($attributes);
    }

    if (($name = $options->getName()) !== NULL && $name !== '') {
      $this->grants->setName($name);
    }

    if (($roomConfig = $options->getRoomConfig()) !== NULL) {
      $this->grants->setRoomConfig($roomConfig);
    }

    if (($kind = $options->getKind()) !== NULL && $kind !== '') {
      $this->grants->setKind($kind);
    }

    if (($kindDetails = $options->getKindDetails()) !== NULL && $kindDetails !== []) {
      $this->grants->setKindDetails($kindDetails);
    }

    if (($roomPreset = $options->getRoomPreset()) !== NULL && $roomPreset !== '') {
      $this->grants->setRoomPreset($roomPreset);
    }

    return $this;
  }

  /**
   * Set the video grant to the token.
   *
   * @param \Agence104\LiveKit\VideoGrant $videoGrant
   *   The video grant.
   *
   * @return $this
   */
  public function setGrant(VideoGrant $videoGrant): self {
    $this->grants->setVideoGrant($videoGrant);
    return $this;
  }

  /**
   * Get the video grant.
   *
   * @return \Agence104\LiveKit\VideoGrant|null
   *   The video grant.
   */
  public function getGrant(): ?VideoGrant {
    return $this->grants->getVideoGrant();
  }

  /**
   * Set a SIP grant to the token.
   *
   * @param \Agence104\LiveKit\SIPGrant $sipGrant
   *   The SIP grant.
   *
   * @return $this
   */
  public function setSipGrant(SIPGrant $sipGrant): self {
    $this->grants->setSipGrant($sipGrant);
    return $this;
  }

  /**
   * Get the SIP grant.
   *
   * @return \Agence104\LiveKit\SIPGrant|null
   *   The SIP grant.
   */
  public function getSipGrant(): ?SIPGrant {
    return $this->grants->getSipGrant();
  }

  /**
   * Set an agent grant to the token.
   *
   * @param \Agence104\LiveKit\AgentGrant $agentGrant
   *   The agent grant.
   *
   * @return $this
   */
  public function setAgentGrant(AgentGrant $agentGrant): self {
    $this->grants->setAgentGrant($agentGrant);
    return $this;
  }

  /**
   * Get the agent grant.
   *
   * @return \Agence104\LiveKit\AgentGrant|null
   *   The agent grant.
   */
  public function getAgentGrant(): ?AgentGrant {
    return $this->grants->getAgentGrant();
  }

  /**
   * Set an inference grant to the token.
   *
   * @param \Agence104\LiveKit\InferenceGrant $inferenceGrant
   *   The inference grant.
   *
   * @return $this
   */
  public function setInferenceGrant(InferenceGrant $inferenceGrant): self {
    $this->grants->setInferenceGrant($inferenceGrant);
    return $this;
  }

  /**
   * Get the inference grant.
   *
   * @return \Agence104\LiveKit\InferenceGrant|null
   *   The inference grant.
   */
  public function getInferenceGrant(): ?InferenceGrant {
    return $this->grants->getInferenceGrant();
  }

  /**
   * Set an observability grant to the token.
   *
   * @param \Agence104\LiveKit\ObservabilityGrant $observabilityGrant
   *   The observability grant.
   *
   * @return $this
   */
  public function setObservabilityGrant(ObservabilityGrant $observabilityGrant): self {
    $this->grants->setObservabilityGrant($observabilityGrant);
    return $this;
  }

  /**
   * Get the observability grant.
   *
   * @return \Agence104\LiveKit\ObservabilityGrant|null
   *   The observability grant.
   */
  public function getObservabilityGrant(): ?ObservabilityGrant {
    return $this->grants->getObservabilityGrant();
  }

  /**
   * Set participant metadata, only used when joining a room.
   *
   * @param string $metadata
   *   The metadata value.
   *
   * @return $this
   */
  public function setMetadata(string $metadata): self {
    $this->grants->setMetaData($metadata);
    return $this;
  }

  /**
   * Set attributes to be passed to the Participant.
   *
   * @param array $attributes
   *   The attributes array.
   *
   * @return $this
   */
  public function setAttributes(array $attributes): self {
    $this->grants->setAttributes($attributes);
    return $this;
  }

  /**
   * Get the SHA256 hash to the token.
   *
   * @return string|null
   *   The SHA256 hash of the token, or NULL when it carries none. Only
   *   webhook tokens carry a hash.
   */
  public function getSha256(): ?string {
    return $this->grants->getSha256();
  }

  /**
   * Set the SHA256 hash to the token.
   *
   * @param string $sha256
   *   The SHA256 hash of the token.
   *
   * @return $this
   */
  public function setSha256(string $sha256): self {
    $this->grants->setSha256($sha256);
    return $this;
  }

  /**
   * Check whether the token may carry sensitive credentials.
   *
   * @return bool
   *   TRUE when the room configuration credentials check is disabled.
   */
  public function isAllowSensitiveCredentials(): bool {
    return $this->allowSensitiveCredentials;
  }

  /**
   * Allow the room configuration to carry sensitive credentials.
   *
   * By default, toJwt() refuses to sign a token whose room configuration
   * egress holds storage secrets or stream URLs, since anyone holding the
   * token can read them. Only allow this for tokens that never leave your
   * servers.
   *
   * @param bool $allow
   *   Whether to allow sensitive credentials.
   *
   * @return $this
   */
  public function setAllowSensitiveCredentials(bool $allow = TRUE): self {
    $this->allowSensitiveCredentials = $allow;
    return $this;
  }

  /**
   * Get the JWT token string.
   *
   * @return string
   *   A signed JWT
   *
   * @throws \Exception
   *   When the identity is missing for a join token, or when the room
   *   configuration carries sensitive credentials and they are not allowed.
   */
  public function toJwt(): string {
    if (!$this->allowSensitiveCredentials) {
      $this->grants->getRoomConfig()?->checkCredentials();
    }

    $payload = [];

    if ($this->identity !== NULL && $this->identity !== '') {
      $payload += [
        "sub" => $this->identity,
        "jti" => $this->identity,
      ];
    }
    elseif ($this->grants->getVideoGrant()?->isRoomJoin()) {
      throw new \Exception('Identity is required to join but has not been set.');
    }

    $jwt_timestamp = time();
    $payload += [
      "exp" => $jwt_timestamp + $this->ttl,
      "nbf" => $jwt_timestamp,
      "iat" => $jwt_timestamp,
      "iss" => $this->apiKey,
    ];
    $payload += $this->grants->getData();

    // Encode map claims as JSON objects. A PHP array whose keys are 0, 1, 2…
    // (e.g. ['0' => 'a']) would otherwise become a JSON list, which the
    // server rejects.
    if (isset($payload['attributes'])) {
      $payload['attributes'] = (object) $payload['attributes'];
    }
    if (isset($payload['roomConfig']['tags'])) {
      $payload['roomConfig']['tags'] = (object) $payload['roomConfig']['tags'];
    }
    // Each dispatch is a message, so an empty one must encode as {}, not [].
    foreach ($payload['roomConfig']['agents'] ?? [] as $i => $agent) {
      if (isset($agent['attributes'])) {
        $agent['attributes'] = (object) $agent['attributes'];
      }
      $payload['roomConfig']['agents'][$i] = (object) $agent;
    }

    return JWT::encode($payload, $this->apiSecret, 'HS256');
  }

  /**
   * Validate the JWT token and return the grants assign from the token.
   *
   * @param string $token
   *   The JWT Token.
   *
   * @return ClaimGrants
   *   The ClaimGrants Object.
   *
   * @throws \Exception
   *   When the token is invalid, or its room configuration carries an egress
   *   and neither the bcmath nor the protobuf PHP extension is loaded.
   */
  public function fromJwt(string $token): ClaimGrants {
    $decoded_token = JWT::decode($token, new Key($this->apiSecret, 'HS256'));

    if (!$decoded_token) {
      throw new \Exception('Invalid token.');
    }

    if (!isset($decoded_token->iss) || !is_string($decoded_token->iss) || !hash_equals($this->apiKey, $decoded_token->iss)) {
      throw new \Exception('Invalid issuer.');
    }

    if (isset($decoded_token->video)) {
      $decoded_token->videoGrant = (array) $decoded_token->video;
      unset($decoded_token->video);
    }

    if (isset($decoded_token->sip)) {
      $decoded_token->sipGrant = (array) $decoded_token->sip;
      unset($decoded_token->sip);
    }

    if (isset($decoded_token->agent)) {
      $decoded_token->agentGrant = (array) $decoded_token->agent;
      unset($decoded_token->agent);
    }

    if (isset($decoded_token->inference)) {
      $decoded_token->inferenceGrant = (array) $decoded_token->inference;
      unset($decoded_token->inference);
    }

    if (isset($decoded_token->observability)) {
      $decoded_token->observabilityGrant = (array) $decoded_token->observability;
      unset($decoded_token->observability);
    }

    if (isset($decoded_token->attributes)) {
      $decoded_token->attributes = (array) $decoded_token->attributes;
    }

    if (isset($decoded_token->roomConfig)) {
      // Recursively convert the decoded objects to arrays, so nested
      // structures like agent dispatches are rebuilt correctly.
      $decoded_token->roomConfig = json_decode(
        json_encode($decoded_token->roomConfig),
        TRUE
      );
    }

    return new ClaimGrants((array) $decoded_token);
  }

}
