<?php

namespace Agence104\LiveKit;

use Livekit\AcceptWhatsAppCallRequest;
use Livekit\AcceptWhatsAppCallResponse;
use Livekit\ConnectorClient as LKConnectorClient;
use Livekit\ConnectTwilioCallRequest;
use Livekit\ConnectTwilioCallResponse;
use Livekit\ConnectWhatsAppCallRequest;
use Livekit\ConnectWhatsAppCallResponse;
use Livekit\DialWhatsAppCallRequest;
use Livekit\DialWhatsAppCallResponse;
use Livekit\DisconnectWhatsAppCallRequest;
use Livekit\DisconnectWhatsAppCallResponse;
use Livekit\SessionDescription;
use Psr\Http\Client\ClientInterface;

/**
 * Define the Connector service client.
 */
class ConnectorServiceClient extends BaseServiceClient {

  /**
   * The Twirp RPC adapter for client implementation.
   */
  protected LKConnectorClient $rpc;

  /**
   * {@inheritdoc}
   */
  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL, ?ClientInterface $httpClient = NULL) {
    parent::__construct($host, $apiKey, $apiSecret, $httpClient);
    $this->rpc = new LKConnectorClient($this->host, $this->httpClient);
  }

  /**
   * Initiate an outbound WhatsApp call.
   *
   * @param string $whatsappPhoneNumberId
   *   Required, the phone number ID of the business initiating the call.
   * @param string $whatsappToPhoneNumber
   *   Required, the number of the user that will receive the call.
   * @param string $whatsappApiKey
   *   Required, the API key of the business initiating the call.
   * @param string $whatsappCloudApiVersion
   *   Required, WhatsApp Cloud API version (e.g. "23.0", "24.0").
   * @param \Agence104\LiveKit\WhatsAppCallOptions|null $options
   *   Optional, additional options for the call.
   *
   * @return \Livekit\DialWhatsAppCallResponse
   *   The response from dialing the WhatsApp call.
   */
  public function dialWhatsAppCall(
    string $whatsappPhoneNumberId,
    string $whatsappToPhoneNumber,
    string $whatsappApiKey,
    string $whatsappCloudApiVersion,
    ?WhatsAppCallOptions $options = NULL
  ): DialWhatsAppCallResponse {
    $data = [
      'whatsapp_phone_number_id' => $whatsappPhoneNumberId,
      'whatsapp_to_phone_number' => $whatsappToPhoneNumber,
      'whatsapp_api_key' => $whatsappApiKey,
      'whatsapp_cloud_api_version' => $whatsappCloudApiVersion,
    ];
    if ($options !== NULL) {
      $data += $options->getData();
    }

    return $this->rpc->DialWhatsAppCall(
      $this->roomCreateAuthHeader($options?->getRoomName()),
      new DialWhatsAppCallRequest($data)
    );
  }

  /**
   * Accept an inbound WhatsApp call.
   *
   * @param string $whatsappPhoneNumberId
   *   Required, the phone number ID of the business connecting the call.
   * @param string $whatsappApiKey
   *   Required, the API key of the business connecting the call.
   * @param string $whatsappCloudApiVersion
   *   Required, WhatsApp Cloud API version (e.g. "23.0", "24.0").
   * @param string $whatsappCallId
   *   Required, the call ID sent by Meta.
   * @param \Livekit\SessionDescription $sdp
   *   Required, the SDP from Meta's call accept webhook.
   * @param \Agence104\LiveKit\WhatsAppCallOptions|null $options
   *   Optional, additional options for the call.
   * @param bool $waitUntilAnswered
   *   Optional, wait for the answer before returning.
   *
   * @return \Livekit\AcceptWhatsAppCallResponse
   *   The response from accepting the WhatsApp call.
   */
  public function acceptWhatsAppCall(
    string $whatsappPhoneNumberId,
    string $whatsappApiKey,
    string $whatsappCloudApiVersion,
    string $whatsappCallId,
    SessionDescription $sdp,
    ?WhatsAppCallOptions $options = NULL,
    bool $waitUntilAnswered = FALSE
  ): AcceptWhatsAppCallResponse {
    $data = [
      'whatsapp_phone_number_id' => $whatsappPhoneNumberId,
      'whatsapp_api_key' => $whatsappApiKey,
      'whatsapp_cloud_api_version' => $whatsappCloudApiVersion,
      'whatsapp_call_id' => $whatsappCallId,
      'sdp' => $sdp,
      'wait_until_answered' => $waitUntilAnswered,
    ];
    if ($options !== NULL) {
      $data += $options->getData();
    }

    return $this->rpc->AcceptWhatsAppCall(
      $this->roomCreateAuthHeader($options?->getRoomName()),
      new AcceptWhatsAppCallRequest($data)
    );
  }

  /**
   * Connect an established WhatsApp call with SDP answer.
   *
   * @param string $whatsappCallId
   *   The call ID sent by Meta.
   * @param \Livekit\SessionDescription $sdp
   *   The SDP answer from Meta.
   * @param bool $waitUntilAnswered
   *   Optional, wait for the answer before returning.
   *
   * @return \Livekit\ConnectWhatsAppCallResponse
   *   The response from connecting the WhatsApp call.
   */
  public function connectWhatsAppCall(
    string $whatsappCallId,
    SessionDescription $sdp,
    bool $waitUntilAnswered = FALSE
  ): ConnectWhatsAppCallResponse {
    return $this->rpc->ConnectWhatsAppCall(
      // Acting on an existing call needs no room permission.
      $this->authHeader(),
      new ConnectWhatsAppCallRequest([
        'whatsapp_call_id' => $whatsappCallId,
        'sdp' => $sdp,
        'wait_until_answered' => $waitUntilAnswered,
      ])
    );
  }

  /**
   * Disconnect an active WhatsApp call.
   *
   * @param string $whatsappCallId
   *   The call ID sent by Meta.
   * @param int $disconnectReason
   *   The reason for disconnecting.
   *   @see \Livekit\DisconnectWhatsAppCallRequest\DisconnectReason for values.
   * @param string $whatsappApiKey
   *   Optional, the API key. Required if disconnect reason is BUSINESS_INITIATED.
   *
   * @return \Livekit\DisconnectWhatsAppCallResponse
   *   The response from disconnecting the WhatsApp call.
   */
  public function disconnectWhatsAppCall(
    string $whatsappCallId,
    int $disconnectReason,
    string $whatsappApiKey = ''
  ): DisconnectWhatsAppCallResponse {
    return $this->rpc->DisconnectWhatsAppCall(
      $this->authHeader(),
      new DisconnectWhatsAppCallRequest([
        'whatsapp_call_id' => $whatsappCallId,
        'disconnect_reason' => $disconnectReason,
        'whatsapp_api_key' => $whatsappApiKey,
      ])
    );
  }

  /**
   * Connect a Twilio call to a LiveKit room.
   *
   * @param int $twilioCallDirection
   *   The direction of the call.
   *   @see \Livekit\ConnectTwilioCallRequest\TwilioCallDirection for values.
   * @param \Agence104\LiveKit\TwilioCallOptions|null $options
   *   Optional, additional options for the call.
   *
   * @return \Livekit\ConnectTwilioCallResponse
   *   The response from connecting the Twilio call.
   */
  public function connectTwilioCall(
    int $twilioCallDirection,
    ?TwilioCallOptions $options = NULL
  ): ConnectTwilioCallResponse {
    $data = [
      'twilio_call_direction' => $twilioCallDirection,
    ];

    if ($options !== NULL) {
      $data += $options->getData();
    }

    return $this->rpc->ConnectTwilioCall(
      $this->roomCreateAuthHeader($options?->getRoomName()),
      new ConnectTwilioCallRequest($data)
    );
  }

  /**
   * Generates the auth header for connector operations.
   *
   * Connector RPCs create the room the call is bridged into, so they require
   * the roomCreate permission, scoped to the room name when one is known.
   *
   * @param string|null $roomName
   *   Optional, the room the call will be connected to. When set, the grant
   *   is scoped to that room.
   *
   * @return array
   *   The authorization context.
   */
  private function roomCreateAuthHeader(?string $roomName): array {
    $videoGrant = new VideoGrant();
    $videoGrant->setRoomCreate();
    if ($roomName !== NULL && $roomName !== '') {
      $videoGrant->setRoomName($roomName);
    }
    return $this->authHeader($videoGrant);
  }

}
