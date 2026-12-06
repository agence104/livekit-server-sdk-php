<?php

namespace Agence104\LiveKit;

use Livekit\CreateIngressRequest;
use Livekit\DeleteIngressRequest;
use Livekit\IngressAudioOptions;
use Livekit\IngressClient;
use Livekit\IngressInfo;
use Livekit\IngressVideoOptions;
use Livekit\ListIngressRequest;
use Livekit\ListIngressResponse;
use Livekit\UpdateIngressRequest;
use Psr\Http\Client\ClientInterface;

/**
 * Define the Ingress service client.
 */
class IngressServiceClient extends BaseServiceClient {

  /**
   * The Twirp RPC adapter for client implementation.
   */
  protected IngressClient $rpc;

  /**
   * {@inheritdoc}
   */
  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL, ?ClientInterface $httpClient = NULL) {
    parent::__construct($host, $apiKey, $apiSecret, $httpClient);
    $this->rpc = new IngressClient($this->host, $this->httpClient);
  }

  /**
   * Create an ingress instance.
   *
   * @param int $inputType
   *   The ingress input type. @see \Livekit\IngressInput class for options.
   * @param string $name
   *   Optional, name to identify the ingress.
   * @param string $roomName
   *   Optional, you can attach to a room at a later time.
   * @param string $participantIdentity
   *   Optional, identity of the participant to publish as.
   * @param string $participantName
   *   Optional, display name of the participant. (used for display only)
   * @param \LiveKit\IngressAudioOptions|null $audio
   *   Optional, custom audio encoding parameters.
   * @param \LiveKit\IngressVideoOptions|null $video
   *   Optional, custom video encoding parameters.
   * @param bool|null $bypassTranscoding
   *   Deprecated, use $enableTranscoding instead. Optional, whether to pass
   *   through the incoming media without transcoding, only compatible with
   *   some input types.
   * @param string $url
   *   Optional, the url to pull the media from, when using inputType URL_INPUT.
   * @param string|null $participantMetadata
   *   Optional, metadata of the publishing participant.
   * @param bool|null $enableTranscoding
   *   Optional, whether to transcode the ingested media. Only WHIP supports
   *   disabling transcoding, and WHIP defaults to no transcoding.
   * @param bool|null $enabled
   *   Optional, whether the ingress accepts new connections. Defaults to TRUE
   *   on the server.
   *
   * @return \Livekit\IngressInfo
   *   The created ingress instance.
   */
  public function createIngress(
    int $inputType,
    string $name = '',
    string $roomName = '',
    string $participantIdentity = '',
    string $participantName = '',
    ?IngressAudioOptions $audio = NULL,
    ?IngressVideoOptions $video = NULL,
    ?bool $bypassTranscoding = NULL,
    ?string $url = NULL,
    ?string $participantMetadata = NULL,
    ?bool $enableTranscoding = NULL,
    ?bool $enabled = NULL
  ): IngressInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setIngressAdmin();
    $params = [
      'input_type' => $inputType,
      'name' => $name,
      'room_name' => $roomName,
      'participant_identity' => $participantIdentity,
      'participant_name' => $participantName,
      'audio' => $audio,
      'video' => $video,
    ];
    // Optional fields are sent only when given, so the server defaults apply
    // otherwise, as in updateIngress().
    if ($url !== NULL) {
      $params['url'] = $url;
    }
    if ($bypassTranscoding !== NULL) {
      $params['bypass_transcoding'] = $bypassTranscoding;
    }
    if ($participantMetadata !== NULL) {
      $params['participant_metadata'] = $participantMetadata;
    }
    if ($enableTranscoding !== NULL) {
      $params['enable_transcoding'] = $enableTranscoding;
    }
    if ($enabled !== NULL) {
      $params['enabled'] = $enabled;
    }
    return $this->rpc->CreateIngress(
      $this->authHeader($videoGrant),
      new CreateIngressRequest($params)
    );
  }

  /**
   * Update an ingress instance.
   *
   * @param string $ingressId
   *   The ingress id.
   * @param string $name
   *   Optional, name to identify the ingress.
   * @param string $roomName
   *   Optional, you can attach to a room at a later time.
   * @param string $participantIdentity
   *   Optional, identity of the participant to publish as.
   * @param string $participantName
   *   Optional, display name of the participant.
   * @param \LiveKit\IngressAudioOptions|null $audio
   *   Optional, custom audio encoding parameters.
   * @param \LiveKit\IngressVideoOptions|null $video
   *   Optional, custom video encoding parameters.
   * @param bool|null $bypassTranscoding
   *   Deprecated, use $enableTranscoding instead. Optional, whether to
   *   forward input media unprocessed, for WHIP only. NULL leaves it
   *   unchanged.
   * @param string|null $participantMetadata
   *   Optional, metadata of the publishing participant.
   * @param bool|null $enableTranscoding
   *   Optional, whether to transcode the ingested media. NULL leaves it
   *   unchanged.
   * @param bool|null $enabled
   *   Optional, whether the ingress accepts new connections. NULL leaves it
   *   unchanged.
   *
   * @return \Livekit\IngressInfo
   *   The updated ingress instance.
   */
  public function updateIngress(
    string $ingressId,
    string $name = '',
    string $roomName = '',
    string $participantIdentity = '',
    string $participantName = '',
    ?IngressAudioOptions $audio = NULL,
    ?IngressVideoOptions $video = NULL,
    ?bool $bypassTranscoding = NULL,
    ?string $participantMetadata = NULL,
    ?bool $enableTranscoding = NULL,
    ?bool $enabled = NULL
  ): IngressInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setIngressAdmin();
    $params = [
      'ingress_id' => $ingressId,
      'name' => $name,
      'room_name' => $roomName,
      'participant_identity' => $participantIdentity,
      'participant_name' => $participantName,
      'audio' => $audio,
      'video' => $video,
    ];
    // The flags are optional fields: sending one, even as FALSE, asks the
    // server to set it, so each is sent only when given.
    if ($bypassTranscoding !== NULL) {
      $params['bypass_transcoding'] = $bypassTranscoding;
    }
    if ($participantMetadata !== NULL) {
      $params['participant_metadata'] = $participantMetadata;
    }
    if ($enableTranscoding !== NULL) {
      $params['enable_transcoding'] = $enableTranscoding;
    }
    if ($enabled !== NULL) {
      $params['enabled'] = $enabled;
    }
    return $this->rpc->UpdateIngress(
      $this->authHeader($videoGrant),
      new UpdateIngressRequest($params)
    );
  }

  /**
   * Gets the list of active ingress.
   *
   * @param string $roomName
   *   Optional, the room name, otherwise lists all ingress endpoints.
   * @param string $ingressId
   *   Optional, filter by an ingress ID.
   * @param string $pageToken
   *   Optional, pagination token from a previous response's next_page_token.
   *
   * @return \Livekit\ListIngressResponse
   *   The list of ingress instances.
   */
  public function listIngress(
    string $roomName = '',
    string $ingressId = '',
    string $pageToken = ''
  ): ListIngressResponse {
    $videoGrant = new VideoGrant();
    $videoGrant->setIngressAdmin();
    $params = [
      'room_name' => $roomName,
      'ingress_id' => $ingressId,
    ];
    $params = $this->withPageToken($params, $pageToken);
    return $this->rpc->ListIngress(
      $this->authHeader($videoGrant),
      new ListIngressRequest($params)
    );
  }

  /**
   * Delete an ingress instance.
   *
   * @param string $ingressId
   *   The ingress id.
   *
   * @return \Livekit\IngressInfo
   *   The deleted ingress instance.
   */
  public function deleteIngress(string $ingressId): IngressInfo {
    $videoGrant = new VideoGrant();
    $videoGrant->setIngressAdmin();
    return $this->rpc->DeleteIngress(
      $this->authHeader($videoGrant),
      new DeleteIngressRequest([
        'ingress_id' => $ingressId,
      ])
    );
  }

}
