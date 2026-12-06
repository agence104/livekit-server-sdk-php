<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\ConnectorServiceClient;
use Agence104\LiveKit\TwilioCallOptions;
use Agence104\LiveKit\WhatsAppCallOptions;
use Livekit\AcceptWhatsAppCallRequest;
use Livekit\ConnectTwilioCallRequest;
use Livekit\ConnectTwilioCallRequest\TwilioCallDirection;
use Livekit\ConnectWhatsAppCallRequest;
use Livekit\DialWhatsAppCallRequest;
use Livekit\DisconnectWhatsAppCallRequest;
use Livekit\DisconnectWhatsAppCallRequest\DisconnectReason;
use Livekit\SessionDescription;
use PHPUnit\Framework\TestCase;

/**
 * Tests the ConnectorServiceClient class.
 */
class ConnectorServiceClientTest extends TestCase {

  /**
   * The connector service client instance.
   */
  private ConnectorServiceClient $client;

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    try {
      $this->client = new ConnectorServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up ConnectorServiceClient: ' . $e->getMessage());
    }
  }

  /**
   * Tests that all request messages used by the client can be constructed.
   *
   * This guards against missing generated dependencies (livekit_rtc.proto)
   * and field-name drift between the wrapper and the generated code.
   */
  public function testRequestConstruction(): void {
    $sdp = new SessionDescription([
      'type' => 'offer',
      'sdp' => 'v=0...',
    ]);
    $this->assertEquals('offer', $sdp->getType());

    $dial = new DialWhatsAppCallRequest([
      'whatsapp_phone_number_id' => 'phone-id',
      'whatsapp_to_phone_number' => '+15550001111',
      'whatsapp_api_key' => 'key',
      'whatsapp_cloud_api_version' => '24.0',
      'room_name' => 'my-room',
    ]);
    $this->assertEquals('phone-id', $dial->getWhatsappPhoneNumberId());

    $accept = new AcceptWhatsAppCallRequest([
      'whatsapp_phone_number_id' => 'phone-id',
      'whatsapp_api_key' => 'key',
      'whatsapp_cloud_api_version' => '24.0',
      'whatsapp_call_id' => 'call-id',
      'sdp' => $sdp,
      'wait_until_answered' => TRUE,
    ]);
    $this->assertEquals('call-id', $accept->getWhatsappCallId());

    $connect = new ConnectWhatsAppCallRequest([
      'whatsapp_call_id' => 'call-id',
      'sdp' => $sdp,
      'wait_until_answered' => TRUE,
    ]);
    $this->assertTrue($connect->getWaitUntilAnswered());

    $disconnect = new DisconnectWhatsAppCallRequest([
      'whatsapp_call_id' => 'call-id',
      'disconnect_reason' => DisconnectReason::BUSINESS_INITIATED,
      'whatsapp_api_key' => 'key',
    ]);
    $this->assertEquals(DisconnectReason::BUSINESS_INITIATED, $disconnect->getDisconnectReason());

    $twilio = new ConnectTwilioCallRequest([
      'twilio_call_direction' => TwilioCallDirection::TWILIO_CALL_DIRECTION_INBOUND,
      'room_name' => 'my-room',
    ]);
    $this->assertEquals('my-room', $twilio->getRoomName());
  }

  /**
   * Tests the WhatsAppCallOptions class.
   */
  public function testWhatsAppCallOptions(): void {
    $options = new WhatsAppCallOptions([
      'room_name' => 'my-room',
      'participant_identity' => 'wa-user',
      'participant_attributes' => ['myKey' => 'value'],
      'ringing_timeout' => 20,
    ]);

    $this->assertEquals('my-room', $options->getRoomName());
    $this->assertEquals('wa-user', $options->getParticipantIdentity());
    // Attribute map keys must not be case-converted.
    $this->assertEquals(['myKey' => 'value'], $options->getParticipantAttributes());
    // Duration fields accept plain seconds in the constructor and setter.
    $this->assertEquals(20, $options->getRingingTimeout()->getSeconds());
    $options->setRingingTimeout(45);
    $this->assertEquals(45, $options->getRingingTimeout()->getSeconds());

    // Duration messages pass through untouched.
    $duration = new \Google\Protobuf\Duration(['seconds' => 99]);
    $options->setRingingTimeout($duration);
    $this->assertSame($duration, $options->getRingingTimeout());
  }

  /**
   * Tests the TwilioCallOptions class.
   */
  public function testTwilioCallOptions(): void {
    $options = new TwilioCallOptions([
      'room_name' => 'my-room',
      'participant_identity' => 'twilio-user',
      'participant_attributes' => ['myKey' => 'value'],
    ]);

    $this->assertEquals('my-room', $options->getRoomName());
    $this->assertEquals('twilio-user', $options->getParticipantIdentity());
    // Attribute map keys must not be case-converted.
    $this->assertEquals(['myKey' => 'value'], $options->getParticipantAttributes());
  }

}
