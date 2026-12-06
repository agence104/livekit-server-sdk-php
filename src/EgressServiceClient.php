<?php

namespace Agence104\LiveKit;

use Livekit\AudioMixing;
use Livekit\DirectFileOutput;
use Livekit\EgressClient;
use Livekit\EgressInfo;
use Livekit\EncodedFileOutput;
use Livekit\EncodingOptions;
use Livekit\ImageOutput;
use Livekit\ListEgressRequest;
use Livekit\ListEgressResponse;
use Livekit\ParticipantEgressRequest;
use Livekit\RoomCompositeEgressRequest;
use Livekit\SegmentedFileOutput;
use Livekit\StartEgressRequest;
use Livekit\StopEgressRequest;
use Livekit\StreamDestination;
use Livekit\StreamOutput;
use Livekit\TrackCompositeEgressRequest;
use Livekit\TrackEgressRequest;
use Livekit\UpdateLayoutRequest;
use Livekit\UpdateStreamRequest;
use Livekit\WebEgressRequest;
use Livekit\WebhookConfig;
use Psr\Http\Client\ClientInterface;

/**
 * Define the Egress service client.
 */
class EgressServiceClient extends BaseServiceClient {

  /**
   * The Twirp RPC adapter for client implementation.
   */
  protected EgressClient $rpc;

  /**
   * {@inheritdoc}
   */
  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL, ?ClientInterface $httpClient = NULL) {
    parent::__construct($host, $apiKey, $apiSecret, $httpClient);
    $this->rpc = new EgressClient($this->host, $this->httpClient);
  }

  /**
   * Get the stream output parameters.
   *
   * @param \Agence104\LiveKit\EncodedOutputs|\Livekit\EncodedFileOutput|\Livekit\StreamOutput|\Livekit\SegmentedFileOutput|\Livekit\ImageOutput $output
   *   The output stream.
   * @param \Livekit\EncodingOptions|int|null $options
   *   A \Livekit\EncodingOptionsPreset value, or custom encoding options.
   *
   * @return array
   *   The output parameters as a list: the deprecated single file, stream
   *   (always NULL; streams go in the stream output list) and segments
   *   outputs, the preset, the advanced options, then the file, stream,
   *   segment and image output lists.
   */
  public function getOutputParams(
    EncodedOutputs|EncodedFileOutput|StreamOutput|SegmentedFileOutput|ImageOutput $output,
    EncodingOptions|int|null $options = NULL
  ): array {
    $file = NULL;
    $fileOutputs = NULL;
    $stream = NULL;
    $streamOutputs = NULL;
    $preset = NULL;
    $advanced = NULL;
    $segments = NULL;
    $segmentOutputs = NULL;
    $imageOutputs = NULL;

    if ($output instanceof EncodedOutputs) {
      $fileOutputs = $output->getFile() ? [$output->getFile()] : NULL;
      $streamOutputs = $output->getStream() ? [$output->getStream()] : NULL;
      $segmentOutputs = $output->getSegments() ? [$output->getSegments()] : NULL;
      $imageOutputs = $output->getImage() ? [$output->getImage()] : NULL;
    }
    // File paths and prefixes are optional: the server names the files
    // itself when they are empty.
    elseif ($output instanceof EncodedFileOutput) {
      $file = $output;
      $fileOutputs = [$file];
    }
    elseif ($output instanceof SegmentedFileOutput) {
      $segments = $output;
      $segmentOutputs = [$segments];
    }
    elseif ($output instanceof StreamOutput) {
      $streamOutputs = [$output];
    }
    elseif ($output instanceof ImageOutput) {
      $imageOutputs = [$output];
    }

    // Presets are integers, and H264_720P_30 is 0, so compare against NULL.
    if ($options !== NULL) {
      if (is_int($options)) {
        $preset = $options;
      }
      else {
        $advanced = $options;
      }
    }

    return [
      $file,
      $stream,
      $segments,
      $preset,
      $advanced,
      $fileOutputs,
      $streamOutputs,
      $segmentOutputs,
      $imageOutputs,
    ];
  }

  /**
   * Build the output, encoding and webhook fields of an egress request.
   *
   * @param \Agence104\LiveKit\EncodedOutputs|\Livekit\EncodedFileOutput|\Livekit\StreamOutput|\Livekit\SegmentedFileOutput|\Livekit\ImageOutput $output
   *   The egress output.
   * @param \Livekit\EncodingOptions|int|null $options
   *   A \Livekit\EncodingOptionsPreset value, or custom encoding options.
   * @param \Livekit\WebhookConfig[]|null $webhooks
   *   Extra webhooks to call for this request.
   * @param bool $withDeprecatedOutputs
   *   Whether the request also has the deprecated single file and segments
   *   fields, which older servers read.
   *
   * @return array
   *   The request fields.
   */
  private function outputFields(
    EncodedOutputs|EncodedFileOutput|StreamOutput|SegmentedFileOutput|ImageOutput $output,
    EncodingOptions|int|null $options,
    ?array $webhooks,
    bool $withDeprecatedOutputs = TRUE
  ): array {
    [
      $file,
      ,
      $segments,
      $preset,
      $advanced,
      $fileOutputs,
      $streamOutputs,
      $segmentOutputs,
      $imageOutputs,
    ] = $this->getOutputParams($output, $options);

    $data = array_filter([
      'file_outputs' => $fileOutputs,
      'stream_outputs' => $streamOutputs,
      'segment_outputs' => $segmentOutputs,
      'image_outputs' => $imageOutputs,
      'webhooks' => $webhooks,
    ]);

    if ($withDeprecatedOutputs) {
      if ($file) {
        $data['file'] = $file;
      }
      elseif ($segments) {
        $data['segments'] = $segments;
      }
    }

    if ($preset !== NULL) {
      $data['preset'] = $preset;
    }
    elseif ($advanced !== NULL) {
      $data['advanced'] = $advanced;
    }

    return $data;
  }

  /**
   * Generates the auth header for egress operations.
   *
   * @return array
   *   The authorization context.
   */
  private function recordAuthHeader(): array {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomRecord();
    return $this->authHeader($videoGrant);
  }

  /**
   * Starts a room composite egress which uses a web template.
   *
   * @param string $roomName
   *   The name of the room.
   * @param string $layout
   *   The egress layout.
   * @param \Agence104\LiveKit\EncodedOutputs|\Livekit\EncodedFileOutput|\Livekit\StreamOutput|\Livekit\SegmentedFileOutput|\Livekit\ImageOutput $output
   *   The egress output.
   * @param \Livekit\EncodingOptions|int|null $options
   *   A \Livekit\EncodingOptionsPreset value, or custom encoding options.
   * @param bool $audioOnly
   *   The flag which defines if we record only the audio or not.
   * @param bool $videoOnly
   *   The flag which defines if we record only the video or not.
   * @param string $customBaseUrl
   *   The custom template url. (default https://recorder.livekit.io)
   * @param int $audioMixing
   *   The audio mixing mode. Only applies to audio_only egress. Use AudioMixing constants.
   * @param \Livekit\WebhookConfig[]|null $webhooks
   *   Extra webhooks to call for this request.
   *
   * @return \Livekit\EgressInfo
   *   The egress info.
   */
  public function startRoomCompositeEgress(
    string $roomName,
    string $layout,
    EncodedOutputs|EncodedFileOutput|StreamOutput|SegmentedFileOutput|ImageOutput $output,
    EncodingOptions|int|null $options = NULL,
    bool $audioOnly = FALSE,
    bool $videoOnly = FALSE,
    string $customBaseUrl = '',
    int $audioMixing = AudioMixing::DEFAULT_MIXING,
    ?array $webhooks = NULL
  ): EgressInfo {
    // Set the request data.
    $data = [
      'room_name' => $roomName,
      'layout' => $layout,
      'audio_only' => $audioOnly,
      'video_only' => $videoOnly,
      'custom_base_url' => $customBaseUrl,
    ];

    if ($audioOnly && $audioMixing !== AudioMixing::DEFAULT_MIXING) {
      $data['audio_mixing'] = $audioMixing;
    }

    $data += $this->outputFields($output, $options, $webhooks);

    return $this->rpc->StartRoomCompositeEgress(
      $this->recordAuthHeader(),
      new RoomCompositeEgressRequest($data)
    );
  }

  /**
   * Starts a Web egress.
   *
   * @param string $url
   *   The URL of the web page to record.
   * @param \Agence104\LiveKit\EncodedOutputs|\Livekit\EncodedFileOutput|\Livekit\StreamOutput|\Livekit\SegmentedFileOutput|\Livekit\ImageOutput $output
   *   The egress output.
   * @param \Livekit\EncodingOptions|int|null $options
   *   A \Livekit\EncodingOptionsPreset value, or custom encoding options.
   * @param bool $audioOnly
   *   The flag which defines if we record only the audio or not.
   * @param bool $videoOnly
   *   The flag which defines if we record only the video or not.
   * @param bool $awaitStartSignal
   *   The flag which defines if we wait for the start signal or not.
   * @param \Livekit\WebhookConfig[]|null $webhooks
   *   Extra webhooks to call for this request.
   *
   * @return \Livekit\EgressInfo
   *   The egress info.
   */
  public function startWebEgress(
    string $url,
    EncodedOutputs|EncodedFileOutput|StreamOutput|SegmentedFileOutput|ImageOutput $output,
    EncodingOptions|int|null $options = NULL,
    bool $audioOnly = FALSE,
    bool $videoOnly = FALSE,
    bool $awaitStartSignal = FALSE,
    ?array $webhooks = NULL
  ): EgressInfo {
    // Set the request data.
    $data = [
      'url' => $url,
      'audio_only' => $audioOnly,
      'video_only' => $videoOnly,
      'await_start_signal' => $awaitStartSignal,
    ];

    $data += $this->outputFields($output, $options, $webhooks);

    return $this->rpc->StartWebEgress(
      $this->recordAuthHeader(),
      new WebEgressRequest($data)
    );
  }

  /**
   * Starts a participant egress to record audio and video from a single participant.
   *
   * @param string $roomName
   *   The name of the room.
   * @param string $identity
   *   The identity of the participant.
   * @param \Agence104\LiveKit\EncodedOutputs|\Livekit\EncodedFileOutput|\Livekit\StreamOutput|\Livekit\SegmentedFileOutput|\Livekit\ImageOutput $output
   *   The egress output.
   * @param \Livekit\EncodingOptions|int|null $options
   *   A \Livekit\EncodingOptionsPreset value, or custom encoding options.
   * @param bool $screenShare
   *   Whether to record screen share only (default false).
   * @param \Livekit\WebhookConfig[]|null $webhooks
   *   Extra webhooks to call for this request.
   *
   * @return \Livekit\EgressInfo
   *   The egress info.
   */
  public function startParticipantEgress(
    string $roomName,
    string $identity,
    EncodedOutputs|EncodedFileOutput|StreamOutput|SegmentedFileOutput|ImageOutput $output,
    EncodingOptions|int|null $options = NULL,
    bool $screenShare = FALSE,
    ?array $webhooks = NULL
  ): EgressInfo {
    // Set the request data.
    $data = [
      'room_name' => $roomName,
      'identity' => $identity,
      'screen_share' => $screenShare,
    ];

    // Unlike the other egress requests, ParticipantEgressRequest has no
    // deprecated single file or segments field.
    $data += $this->outputFields($output, $options, $webhooks, FALSE);

    return $this->rpc->StartParticipantEgress(
      $this->recordAuthHeader(),
      new ParticipantEgressRequest($data)
    );
  }

  /**
   * Starts a track composite egress with up to one audio and one video track.
   *
   * Track IDs can be found using webhooks or one of the server SDKs.
   *
   * @param string $roomName
   *   The name of the room.
   * @param \Agence104\LiveKit\EncodedOutputs|\Livekit\EncodedFileOutput|\Livekit\StreamOutput|\Livekit\SegmentedFileOutput|\Livekit\ImageOutput $output
   *   The file or stream output.
   * @param string $audioTrackId
   *   The audio track id.
   * @param string $videoTrackId
   *   The video track id.
   * @param \Livekit\EncodingOptions|int|null $options
   *   A \Livekit\EncodingOptionsPreset value, or custom encoding options.
   * @param \Livekit\WebhookConfig[]|null $webhooks
   *   Extra webhooks to call for this request.
   *
   * @return \Livekit\EgressInfo
   *   The egress info.
   */
  public function startTrackCompositeEgress(
    string $roomName,
    EncodedOutputs|EncodedFileOutput|StreamOutput|SegmentedFileOutput|ImageOutput $output,
    string $audioTrackId = '',
    string $videoTrackId = '',
    EncodingOptions|int|null $options = NULL,
    ?array $webhooks = NULL
  ): EgressInfo {
    // Set the request data.
    $data = [
      'room_name' => $roomName,
      'audio_track_id' => $audioTrackId,
      'video_track_id' => $videoTrackId,
    ];

    $data += $this->outputFields($output, $options, $webhooks);

    return $this->rpc->StartTrackCompositeEgress(
      $this->recordAuthHeader(),
      new TrackCompositeEgressRequest($data)
    );
  }

  /**
   * Starts a track egress.
   *
   * Track ID can be found using webhooks or one of the server SDKs.
   *
   * @param string $roomName
   *   The name of the room.
   * @param \Livekit\DirectFileOutput|string $output
   *   The file or websocket output.
   * @param string $trackId
   *   The track id.
   * @param \Livekit\WebhookConfig[]|null $webhooks
   *   Extra webhooks to call for this request.
   *
   * @return \Livekit\EgressInfo
   *   The egress info.
   */
  public function startTrackEgress(
    string $roomName,
    DirectFileOutput|string $output,
    string $trackId,
    ?array $webhooks = NULL
  ): EgressInfo {
    // Set the request data.
    $data = [
      'room_name' => $roomName,
      'track_id' => $trackId,
    ];
    // The file path is optional: the server names the file when it is empty.
    if ($output instanceof DirectFileOutput) {
      $data['file'] = $output;
    }
    else {
      $data['websocket_url'] = $output;
    }

    if ($webhooks) {
      $data['webhooks'] = $webhooks;
    }

    return $this->rpc->StartTrackEgress(
      $this->recordAuthHeader(),
      new TrackEgressRequest($data)
    );
  }

  /**
   * Updates the web layout of an active RoomCompositeEgress.
   *
   * @param string $egressId
   *   The egress id.
   * @param string $layout
   *   The egress layout.
   *
   * @return \Livekit\EgressInfo
   *   The egress info.
   */
  public function updateLayout(
    string $egressId,
    string $layout
  ): EgressInfo {
    return $this->rpc->UpdateLayout(
      $this->recordAuthHeader(),
      new UpdateLayoutRequest([
        'egress_id' => $egressId,
        'layout' => $layout,
      ])
    );
  }

  /**
   * Adds or removes stream urls from an active stream.
   *
   * @param string $egressId
   *   The egress id.
   * @param array $addOutputUrls
   *   The output Urls to add to the active stream.
   * @param array $removeOutputUrls
   *   The output Urls to remove from the active stream.
   * @param \Livekit\StreamDestination[]|array[] $addDestinations
   *   Optional, stream destinations to add, each with an ID of your choice.
   *   The ID is reported back on the matching \Livekit\StreamInfo. Accepts
   *   StreamDestination objects or arrays with 'id' and 'url' keys.
   *
   * @return \Livekit\EgressInfo
   *   The egress info.
   */
  public function updateStream(
    string $egressId,
    array $addOutputUrls = [],
    array $removeOutputUrls = [],
    array $addDestinations = []
  ): EgressInfo {
    return $this->rpc->UpdateStream(
      $this->recordAuthHeader(),
      new UpdateStreamRequest([
        'egress_id' => $egressId,
        'add_output_urls' => $addOutputUrls,
        'remove_output_urls' => $removeOutputUrls,
        'add_destinations' => array_map(
          fn ($destination) => $destination instanceof StreamDestination
            ? $destination
            : new StreamDestination($destination),
          $addDestinations
        ),
      ])
    );
  }

  /**
   * Gets the list of active egress. Does not include completed egress.
   *
   * @param string $roomName
   *   The name of the room.
   * @param string $egressId
   *   Optional, filter by an egress ID.
   * @param bool $active
   *   Optional, list active egress only.
   * @param string $pageToken
   *   Optional, pagination token from a previous response's next_page_token.
   *
   * @return \Livekit\ListEgressResponse
   *   The list of egress.
   */
  public function listEgress(
    string $roomName = '',
    string $egressId = '',
    bool $active = FALSE,
    string $pageToken = ''
  ): ListEgressResponse {
    $params = [
      'room_name' => $roomName,
      'egress_id' => $egressId,
      'active' => $active,
    ];
    $params = $this->withPageToken($params, $pageToken);
    return $this->rpc->ListEgress(
      $this->recordAuthHeader(),
      new ListEgressRequest($params)
    );
  }

  /**
   * Starts an egress from a complete request.
   *
   * The unified StartEgress RPC describes the source (template, web page or
   * media track), the encoding, the outputs, the storage and the webhooks
   * in one message. It is the only way to reach options the per-type start
   * methods do not expose, such as the passthrough preset for a single
   * media track.
   *
   * @param \Livekit\StartEgressRequest $request
   *   The egress request.
   *
   * @return \Livekit\EgressInfo
   *   The egress info.
   */
  public function startEgress(StartEgressRequest $request): EgressInfo {
    return $this->rpc->StartEgress(
      $this->recordAuthHeader(),
      $request
    );
  }

  /**
   * Stops an active egress.
   *
   * @param string $egressId
   *   The egress id.
   *
   * @return \Livekit\EgressInfo
   *   The egress info.
   */
  public function stopEgress(string $egressId): EgressInfo {
    return $this->rpc->StopEgress(
      $this->recordAuthHeader(),
      new StopEgressRequest([
        'egress_id' => $egressId,
      ])
    );
  }

}
