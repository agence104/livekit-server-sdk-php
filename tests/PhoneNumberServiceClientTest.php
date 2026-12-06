<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\PhoneNumberServiceClient;
use Livekit\GetPhoneNumberRequest;
use Livekit\ListPhoneNumbersRequest;
use Livekit\ListPhoneNumbersResponse;
use Livekit\PurchasePhoneNumberRequest;
use Livekit\ReleasePhoneNumbersRequest;
use Livekit\SearchPhoneNumbersRequest;
use Livekit\SearchPhoneNumbersResponse;
use Livekit\TokenPagination;
use Livekit\UpdatePhoneNumberRequest;
use PHPUnit\Framework\TestCase;

/**
 * Tests the PhoneNumberServiceClient class.
 *
 * The phone number service is a LiveKit Cloud API; the live tests are only
 * run when the LIVEKIT_CLOUD_TESTS environment variable is set, since a
 * self-hosted server does not serve these endpoints.
 */
class PhoneNumberServiceClientTest extends TestCase {

  /**
   * The phone number service client instance.
   */
  private PhoneNumberServiceClient $client;

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    try {
      $this->client = new PhoneNumberServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up PhoneNumberServiceClient: ' . $e->getMessage());
    }
  }

  /**
   * Tests that all request messages used by the client can be constructed.
   */
  public function testRequestConstruction(): void {
    $search = new SearchPhoneNumbersRequest([
      'country_code' => 'US',
      'area_code' => '415',
      'limit' => 10,
      'page_token' => new TokenPagination(['token' => 'next']),
    ]);
    $this->assertEquals('US', $search->getCountryCode());
    $this->assertEquals('next', $search->getPageToken()->getToken());

    $purchase = new PurchasePhoneNumberRequest([
      'phone_numbers' => ['+14155551234'],
      'sip_dispatch_rule_id' => 'sdr_rule',
    ]);
    $this->assertEquals('sdr_rule', $purchase->getSipDispatchRuleId());

    $list = new ListPhoneNumbersRequest([
      'limit' => 10,
      'statuses' => [\Livekit\PhoneNumberStatus::PHONE_NUMBER_STATUS_ACTIVE],
      'sip_dispatch_rule_id' => 'sdr_rule',
      'page_token' => new TokenPagination(['token' => 'next']),
    ]);
    $this->assertEquals(10, $list->getLimit());

    $get = new GetPhoneNumberRequest(['id' => 'pn_123']);
    $this->assertEquals('pn_123', $get->getId());

    $update = new UpdatePhoneNumberRequest([
      'id' => 'pn_123',
      'phone_number' => '+14155551234',
      'sip_dispatch_rule_id' => 'sdr_rule',
    ]);
    $this->assertEquals('sdr_rule', $update->getSipDispatchRuleId());

    $release = new ReleasePhoneNumbersRequest([
      'ids' => ['pn_123'],
      'phone_numbers' => ['+14155551234'],
    ]);
    $this->assertCount(1, $release->getIds());
  }

  /**
   * Tests that getPhoneNumber requires an identifier.
   */
  public function testGetPhoneNumberRequiresIdentifier(): void {
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Either an ID or a phone number is required.');
    $this->client->getPhoneNumber();
  }

  /**
   * Tests that updatePhoneNumber requires an identifier.
   */
  public function testUpdatePhoneNumberRequiresIdentifier(): void {
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Either an ID or a phone number is required.');
    $this->client->updatePhoneNumber('sdr_rule');
  }

  /**
   * Tests that releasePhoneNumbers requires at least one identifier.
   */
  public function testReleasePhoneNumbersRequiresIdentifiers(): void {
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Either IDs or phone numbers are required.');
    $this->client->releasePhoneNumbers();
  }

  /**
   * Tests searching for available phone numbers.
   */
  public function testSearchPhoneNumbers(): void {
    if (!getenv('LIVEKIT_CLOUD_TESTS')) {
      $this->markTestSkipped('Requires LiveKit Cloud; set LIVEKIT_CLOUD_TESTS to run.');
    }
    $response = $this->client->searchPhoneNumbers('US');
    $this->assertInstanceOf(SearchPhoneNumbersResponse::class, $response);
  }

  /**
   * Tests listing phone numbers.
   */
  public function testListPhoneNumbers(): void {
    if (!getenv('LIVEKIT_CLOUD_TESTS')) {
      $this->markTestSkipped('Requires LiveKit Cloud; set LIVEKIT_CLOUD_TESTS to run.');
    }
    $response = $this->client->listPhoneNumbers();
    $this->assertInstanceOf(ListPhoneNumbersResponse::class, $response);
  }

}
