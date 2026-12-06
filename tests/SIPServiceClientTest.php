<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\SIPServiceClient;
use Livekit\CreateSIPParticipantRequest;
use Livekit\Destination;
use Livekit\GetSIPInboundTrunkResponse;
use Livekit\GetSIPOutboundTrunkResponse;
use Livekit\ListSIPDispatchRuleRequest;
use Livekit\ListSIPDispatchRuleResponse;
use Livekit\ListSIPInboundTrunkRequest;
use Livekit\ListSIPInboundTrunkResponse;
use Livekit\ListSIPOutboundTrunkRequest;
use Livekit\ListSIPOutboundTrunkResponse;
use Livekit\Pagination;
use Livekit\SIPDispatchRule;
use Livekit\SIPDispatchRuleDirect;
use Livekit\SIPDispatchRuleInfo;
use Livekit\SIPHeaderOptions;
use Livekit\SIPInboundTrunkInfo;
use Livekit\SIPMediaConfig;
use Livekit\SIPMediaEncryption;
use Livekit\SIPNamedDest;
use Livekit\SIPOutboundConfig;
use Livekit\SIPOutboundTrunkInfo;
use Livekit\SIPRequestDest;
use Livekit\SIPTrunkInfo;
use Livekit\TransferSIPParticipantRequest;
use PHPUnit\Framework\TestCase;

/**
 * Tests the SIPServiceClient class.
 */
class SIPServiceClientTest extends TestCase {

  /**
   * The SIP service client instance.
   */
  private SIPServiceClient $client;

  /**
   * The SIP trunk IDs created by the tests.
   *
   * @var string[]
   */
  private static array $createdTrunkIds = [];

  /**
   * The SIP dispatch rule IDs created by the tests.
   *
   * @var string[]
   */
  private static array $createdDispatchRuleIds = [];

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    try {
      $this->client = new SIPServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up SIPServiceClient: ' . $e->getMessage());
    }
  }

  /**
   * Tears down the test environment.
   *
   * Only removes objects created by this test run, so pointing the suite at
   * a shared server never wipes existing SIP configuration.
   */
  public static function tearDownAfterClass(): void {
    try {
      $client = new SIPServiceClient();
      foreach (self::$createdTrunkIds as $trunkId) {
        try {
          $client->deleteSIPTrunk($trunkId);
        }
        catch (\Exception $e) {
          // Already deleted by the test chain.
        }
      }
      foreach (self::$createdDispatchRuleIds as $ruleId) {
        try {
          $client->deleteSIPDispatchRule($ruleId);
        }
        catch (\Exception $e) {
          // Already deleted by the test chain.
        }
      }
    }
    catch (\Exception $e) {
    }
    parent::tearDownAfterClass();
  }

  /**
   * Tests duration conversion on the SIP options classes.
   *
   * Runs without a server; only exercises the options classes.
   */
  public function testSIPOptionsDurationConversion(): void {
    $options = new \Agence104\LiveKit\SIPParticipantOptions([
      'ringing_timeout' => 25,
      'max_call_duration' => 250,
    ]);
    $this->assertEquals(25, $options->getRingingTimeout()->getSeconds());
    $this->assertEquals(250, $options->getMaxCallDuration()->getSeconds());

    $options->setRingingTimeout(30)->setMaxCallDuration(300);
    $this->assertEquals(30, $options->getRingingTimeout()->getSeconds());
    $this->assertEquals(300, $options->getMaxCallDuration()->getSeconds());

    $transfer = new \Agence104\LiveKit\SIPTransferOptions(['ringing_timeout' => 15]);
    $this->assertEquals(15, $transfer->getRingingTimeout()->getSeconds());

    // Duration messages pass through untouched.
    $duration = new \Google\Protobuf\Duration(['seconds' => 99]);
    $options->setRingingTimeout($duration);
    $this->assertSame($duration, $options->getRingingTimeout());
  }

  /**
   * Tests the To header user override option.
   *
   * Runs without a server; only exercises the options class.
   */
  public function testSIPParticipantOptionsToUserOverride(): void {
    $options = new \Agence104\LiveKit\SIPParticipantOptions(['to_user_override' => '1000']);
    $this->assertEquals('1000', $options->getToUserOverride());

    $options->setToUserOverride('2000');
    $this->assertEquals('2000', $options->getToUserOverride());

    $options->setToUserOverride(NULL);
    $this->assertNull($options->getToUserOverride());
  }

  /**
   * Tests that all request messages used by the client can be constructed.
   *
   * Runs without a server. createSIPParticipant() and
   * transferSIPParticipant() hand-map every option field to a snake_case
   * proto key; this guards against field-name drift between the wrapper
   * and the generated code.
   */
  public function testRequestConstruction(): void {
    $create = new CreateSIPParticipantRequest([
      'sip_trunk_id' => 'trunk-id',
      'sip_call_to' => '+15550001111',
      'to_user_override' => '1000',
      'room_name' => 'my-room',
      'trunk' => new SIPOutboundConfig(['hostname' => 'sip.example.com']),
      'sip_number' => '+15550002222',
      'participant_identity' => 'sip-user',
      'participant_name' => 'SIP User',
      'display_name' => 'Display Name',
      'participant_metadata' => 'metadata',
      'participant_attributes' => ['myKey' => 'value'],
      'dtmf' => '1234#',
      'play_dialtone' => TRUE,
      'hide_phone_number' => TRUE,
      'headers' => ['X-Custom' => 'value'],
      'include_headers' => SIPHeaderOptions::SIP_ALL_HEADERS,
      'ringing_timeout' => new \Google\Protobuf\Duration(['seconds' => 30]),
      'max_call_duration' => new \Google\Protobuf\Duration(['seconds' => 300]),
      'krisp_enabled' => TRUE,
      'media_encryption' => SIPMediaEncryption::SIP_MEDIA_ENCRYPT_ALLOW,
      'media' => new SIPMediaConfig(['only_listed_codecs' => TRUE]),
      'wait_until_answered' => TRUE,
      'sip_request_uri' => new SIPRequestDest(['raw' => 'sip:request@example.com']),
      'sip_to_header' => new SIPNamedDest(['raw' => 'sip:to@example.com']),
      'sip_from_header' => new SIPNamedDest(['raw' => 'sip:from@example.com']),
      'destination' => new Destination(['country' => 'CA']),
    ]);
    $this->assertEquals('trunk-id', $create->getSipTrunkId());
    $this->assertEquals('+15550002222', $create->getSipNumber());
    $this->assertEquals('1000', $create->getToUserOverride());
    $this->assertEquals(30, $create->getRingingTimeout()->getSeconds());
    $this->assertEquals(SIPHeaderOptions::SIP_ALL_HEADERS, $create->getIncludeHeaders());
    $this->assertEquals('CA', $create->getDestination()->getCountry());

    $transfer = new TransferSIPParticipantRequest([
      'room_name' => 'my-room',
      'participant_identity' => 'sip-user',
      'transfer_to' => 'tel:+15550003333',
      'play_dialtone' => TRUE,
      'headers' => ['X-Custom' => 'value'],
      'ringing_timeout' => new \Google\Protobuf\Duration(['seconds' => 15]),
    ]);
    $this->assertEquals('tel:+15550003333', $transfer->getTransferTo());
    $this->assertEquals(15, $transfer->getRingingTimeout()->getSeconds());

    // The list requests take the pagination message the wrappers build from
    // afterId and limit.
    $page = new Pagination(['after_id' => 'ST_last', 'limit' => 25]);
    $inbound = new ListSIPInboundTrunkRequest(['trunk_ids' => ['ST_1'], 'page' => $page]);
    $this->assertEquals(25, $inbound->getPage()->getLimit());
    $outbound = new ListSIPOutboundTrunkRequest(['numbers' => ['+15550001111'], 'page' => $page]);
    $this->assertEquals('ST_last', $outbound->getPage()->getAfterId());
    $rules = new ListSIPDispatchRuleRequest(['trunk_ids' => ['ST_1'], 'page' => $page]);
    $this->assertEquals(25, $rules->getPage()->getLimit());
  }

  /**
   * Tests creating a SIP inbound trunk.
   */
  public function testCreateSIPInboundTrunk(): string {
    $name = 'testInboundTrunk-' . uniqid();
    $trunk = new SIPInboundTrunkInfo([
      'name' => $name,
      'numbers' => ['+15550100001'],
    ]);
    $response = $this->client->createSIPInboundTrunk($trunk);
    $this->assertInstanceOf(SIPInboundTrunkInfo::class, $response);
    $this->assertNotEmpty($response->getSipTrunkId());
    $this->assertEquals($name, $response->getName());

    self::$createdTrunkIds[] = $response->getSipTrunkId();
    return $response->getSipTrunkId();
  }

  /**
   * Tests listing SIP inbound trunks.
   *
   * @depends testCreateSIPInboundTrunk
   */
  public function testListSIPInboundTrunk(string $sipTrunkId): void {
    $response = $this->client->listSIPInboundTrunk();
    $this->assertInstanceOf(ListSIPInboundTrunkResponse::class, $response);
    $this->assertGreaterThanOrEqual(1, $response->getItems()->count());

    $found = FALSE;
    foreach ($response->getItems() as $trunk) {
      if ($trunk->getSipTrunkId() === $sipTrunkId) {
        $found = TRUE;
        break;
      }
    }
    $this->assertTrue($found, 'Created inbound trunk not found in list');
  }

  /**
   * Tests getting a SIP inbound trunk.
   *
   * @depends testCreateSIPInboundTrunk
   */
  public function testGetSIPInboundTrunk(string $sipTrunkId): void {
    $response = $this->client->getSIPInboundTrunk($sipTrunkId);
    $this->assertInstanceOf(GetSIPInboundTrunkResponse::class, $response);
    $this->assertNotNull($response->getTrunk());
    $this->assertEquals($sipTrunkId, $response->getTrunk()->getSipTrunkId());
  }

  /**
   * Tests updating a SIP inbound trunk.
   *
   * @depends testCreateSIPInboundTrunk
   */
  public function testUpdateSIPInboundTrunk(string $sipTrunkId): void {
    $updatedName = 'updatedInboundTrunk-' . uniqid();
    $trunk = new SIPInboundTrunkInfo([
      'name' => $updatedName,
      'numbers' => ['+15550100002'],
    ]);
    $response = $this->client->updateSIPInboundTrunk($sipTrunkId, $trunk);
    $this->assertInstanceOf(SIPInboundTrunkInfo::class, $response);
    $this->assertEquals($updatedName, $response->getName());
  }

  /**
   * Tests deleting a SIP inbound trunk.
   *
   * @depends testCreateSIPInboundTrunk
   */
  public function testDeleteSIPInboundTrunk(string $sipTrunkId): void {
    try {
      $response = $this->client->deleteSIPTrunk($sipTrunkId);
      $this->assertInstanceOf(SIPTrunkInfo::class, $response);
    }
    catch (\Exception $e) {
      $this->fail('Error deleting SIP inbound trunk: ' . $e->getMessage());
    }
  }

  /**
   * Tests creating a SIP outbound trunk.
   */
  public function testCreateSIPOutboundTrunk(): string {
    $name = 'testOutboundTrunk-' . uniqid();
    $trunk = new SIPOutboundTrunkInfo([
      'name' => $name,
      'address' => 'sip.example.com',
      'numbers' => ['+15550200001'],
    ]);
    $response = $this->client->createSIPOutboundTrunk($trunk);
    $this->assertInstanceOf(SIPOutboundTrunkInfo::class, $response);
    $this->assertNotEmpty($response->getSipTrunkId());
    $this->assertEquals($name, $response->getName());

    self::$createdTrunkIds[] = $response->getSipTrunkId();
    return $response->getSipTrunkId();
  }

  /**
   * Tests listing SIP outbound trunks.
   *
   * @depends testCreateSIPOutboundTrunk
   */
  public function testListSIPOutboundTrunk(string $sipTrunkId): void {
    $response = $this->client->listSIPOutboundTrunk();
    $this->assertInstanceOf(ListSIPOutboundTrunkResponse::class, $response);
    $this->assertGreaterThanOrEqual(1, $response->getItems()->count());

    $found = FALSE;
    foreach ($response->getItems() as $trunk) {
      if ($trunk->getSipTrunkId() === $sipTrunkId) {
        $found = TRUE;
        break;
      }
    }
    $this->assertTrue($found, 'Created outbound trunk not found in list');
  }

  /**
   * Tests getting a SIP outbound trunk.
   *
   * @depends testCreateSIPOutboundTrunk
   */
  public function testGetSIPOutboundTrunk(string $sipTrunkId): void {
    $response = $this->client->getSIPOutboundTrunk($sipTrunkId);
    $this->assertInstanceOf(GetSIPOutboundTrunkResponse::class, $response);
    $this->assertNotNull($response->getTrunk());
    $this->assertEquals($sipTrunkId, $response->getTrunk()->getSipTrunkId());
  }

  /**
   * Tests updating a SIP outbound trunk.
   *
   * @depends testCreateSIPOutboundTrunk
   */
  public function testUpdateSIPOutboundTrunk(string $sipTrunkId): void {
    $updatedName = 'updatedOutboundTrunk-' . uniqid();
    $trunk = new SIPOutboundTrunkInfo([
      'name' => $updatedName,
      'address' => 'sip.updated.example.com',
      'numbers' => ['+15550200002'],
    ]);
    $response = $this->client->updateSIPOutboundTrunk($sipTrunkId, $trunk);
    $this->assertInstanceOf(SIPOutboundTrunkInfo::class, $response);
    $this->assertEquals($updatedName, $response->getName());
  }

  /**
   * Tests deleting a SIP outbound trunk.
   *
   * @depends testCreateSIPOutboundTrunk
   */
  public function testDeleteSIPOutboundTrunk(string $sipTrunkId): void {
    try {
      $response = $this->client->deleteSIPTrunk($sipTrunkId);
      $this->assertInstanceOf(SIPTrunkInfo::class, $response);
    }
    catch (\Exception $e) {
      $this->fail('Error deleting SIP outbound trunk: ' . $e->getMessage());
    }
  }

  /**
   * Tests creating a SIP dispatch rule.
   */
  public function testCreateSIPDispatchRule(): string {
    $name = 'testDispatchRule-' . uniqid();
    $dispatchRule = new SIPDispatchRuleInfo([
      'name' => $name,
      'rule' => new SIPDispatchRule([
        'dispatch_rule_direct' => new SIPDispatchRuleDirect([
          'room_name' => 'test-sip-room',
        ]),
      ]),
    ]);
    $response = $this->client->createSIPDispatchRule($dispatchRule);
    $this->assertInstanceOf(SIPDispatchRuleInfo::class, $response);
    $this->assertNotEmpty($response->getSipDispatchRuleId());
    $this->assertEquals($name, $response->getName());

    self::$createdDispatchRuleIds[] = $response->getSipDispatchRuleId();
    return $response->getSipDispatchRuleId();
  }

  /**
   * Tests listing SIP dispatch rules.
   *
   * @depends testCreateSIPDispatchRule
   */
  public function testListSIPDispatchRule(string $sipDispatchRuleId): void {
    $response = $this->client->listSIPDispatchRule();
    $this->assertInstanceOf(ListSIPDispatchRuleResponse::class, $response);
    $this->assertGreaterThanOrEqual(1, $response->getItems()->count());

    $found = FALSE;
    foreach ($response->getItems() as $rule) {
      if ($rule->getSipDispatchRuleId() === $sipDispatchRuleId) {
        $found = TRUE;
        break;
      }
    }
    $this->assertTrue($found, 'Created dispatch rule not found in list');
  }

  /**
   * Tests updating a SIP dispatch rule.
   *
   * @depends testCreateSIPDispatchRule
   */
  public function testUpdateSIPDispatchRule(string $sipDispatchRuleId): void {
    $updatedName = 'updatedDispatchRule-' . uniqid();
    $dispatchRule = new SIPDispatchRuleInfo([
      'name' => $updatedName,
      'rule' => new SIPDispatchRule([
        'dispatch_rule_direct' => new SIPDispatchRuleDirect([
          'room_name' => 'test-sip-room-updated',
        ]),
      ]),
    ]);
    $response = $this->client->updateSIPDispatchRule($sipDispatchRuleId, $dispatchRule);
    $this->assertInstanceOf(SIPDispatchRuleInfo::class, $response);
    $this->assertEquals($updatedName, $response->getName());
  }

  /**
   * Tests deleting a SIP dispatch rule.
   *
   * @depends testCreateSIPDispatchRule
   */
  public function testDeleteSIPDispatchRule(string $sipDispatchRuleId): void {
    try {
      $response = $this->client->deleteSIPDispatchRule($sipDispatchRuleId);
      $this->assertInstanceOf(SIPDispatchRuleInfo::class, $response);
    }
    catch (\Exception $e) {
      $this->fail('Error deleting SIP dispatch rule: ' . $e->getMessage());
    }
  }

}
