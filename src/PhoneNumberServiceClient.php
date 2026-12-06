<?php

namespace Agence104\LiveKit;

use Livekit\GetPhoneNumberRequest;
use Livekit\GetPhoneNumberResponse;
use Livekit\ListPhoneNumbersRequest;
use Livekit\ListPhoneNumbersResponse;
use Livekit\PhoneNumberServiceClient as LKPhoneNumberServiceClient;
use Livekit\PurchasePhoneNumberRequest;
use Livekit\PurchasePhoneNumberResponse;
use Livekit\ReleasePhoneNumbersRequest;
use Livekit\ReleasePhoneNumbersResponse;
use Livekit\SearchPhoneNumbersRequest;
use Livekit\SearchPhoneNumbersResponse;
use Livekit\UpdatePhoneNumberRequest;
use Livekit\UpdatePhoneNumberResponse;
use Psr\Http\Client\ClientInterface;

/**
 * Define the Phone Number service client.
 */
class PhoneNumberServiceClient extends BaseServiceClient {

  /**
   * The Twirp RPC adapter for client implementation.
   */
  protected LKPhoneNumberServiceClient $rpc;

  /**
   * {@inheritdoc}
   */
  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL, ?ClientInterface $httpClient = NULL) {
    parent::__construct($host, $apiKey, $apiSecret, $httpClient);
    $this->rpc = new LKPhoneNumberServiceClient($this->host, $this->httpClient);
  }

  /**
   * Search for available phone numbers.
   *
   * @param string $countryCode
   *   The country code to search in (e.g., "US", "CA").
   * @param string $areaCode
   *   Optional, filter by area code (e.g., "415").
   * @param int|null $limit
   *   Optional, maximum number of results (default: 50).
   * @param string $pageToken
   *   Optional, pagination token from a previous response's next_page_token.
   *
   * @return \Livekit\SearchPhoneNumbersResponse
   *   The search results containing available phone numbers.
   */
  public function searchPhoneNumbers(
    string $countryCode,
    string $areaCode = '',
    ?int $limit = NULL,
    string $pageToken = ''
  ): SearchPhoneNumbersResponse {
    $params = [
      'country_code' => $countryCode,
    ];
    if ($areaCode !== '') {
      $params['area_code'] = $areaCode;
    }
    if ($limit !== NULL) {
      $params['limit'] = $limit;
    }
    $params = $this->withPageToken($params, $pageToken);
    return $this->rpc->SearchPhoneNumbers(
      $this->sipAdminAuthHeader(),
      new SearchPhoneNumbersRequest($params)
    );
  }

  /**
   * Purchase one or more phone numbers.
   *
   * @param string[] $phoneNumbers
   *   The phone numbers to purchase.
   * @param string $sipDispatchRuleId
   *   Optional, SIP dispatch rule ID to apply to all purchased numbers.
   *
   * @return \Livekit\PurchasePhoneNumberResponse
   *   The purchase response containing the purchased phone numbers.
   */
  public function purchasePhoneNumber(
    array $phoneNumbers,
    string $sipDispatchRuleId = ''
  ): PurchasePhoneNumberResponse {
    $params = [
      'phone_numbers' => $phoneNumbers,
    ];
    if ($sipDispatchRuleId !== '') {
      $params['sip_dispatch_rule_id'] = $sipDispatchRuleId;
    }
    return $this->rpc->PurchasePhoneNumber(
      $this->sipAdminAuthHeader(),
      new PurchasePhoneNumberRequest($params)
    );
  }

  /**
   * List phone numbers.
   *
   * @param int|null $limit
   *   Optional, maximum number of results (default: 50).
   * @param int[] $statuses
   *   Optional, filter by statuses.
   *   @see \Livekit\PhoneNumberStatus for values.
   * @param string $sipDispatchRuleId
   *   Optional, filter by SIP dispatch rule ID.
   * @param string $pageToken
   *   Optional, pagination token from a previous response's next_page_token.
   *
   * @return \Livekit\ListPhoneNumbersResponse
   *   The list of phone numbers.
   */
  public function listPhoneNumbers(
    ?int $limit = NULL,
    array $statuses = [],
    string $sipDispatchRuleId = '',
    string $pageToken = ''
  ): ListPhoneNumbersResponse {
    $params = [];
    if ($limit !== NULL) {
      $params['limit'] = $limit;
    }
    if (!empty($statuses)) {
      $params['statuses'] = $statuses;
    }
    if ($sipDispatchRuleId !== '') {
      $params['sip_dispatch_rule_id'] = $sipDispatchRuleId;
    }
    $params = $this->withPageToken($params, $pageToken);
    return $this->rpc->ListPhoneNumbers(
      $this->sipAdminAuthHeader(),
      new ListPhoneNumbersRequest($params)
    );
  }

  /**
   * Get a phone number by ID or phone number string.
   *
   * @param string $id
   *   Optional, the phone number ID.
   * @param string $phoneNumber
   *   Optional, the phone number string.
   *
   * @return \Livekit\GetPhoneNumberResponse
   *   The response containing the phone number details.
   *
   * @throws \Exception
   */
  public function getPhoneNumber(
    string $id = '',
    string $phoneNumber = ''
  ): GetPhoneNumberResponse {
    if ($id === '' && $phoneNumber === '') {
      throw new \Exception('Either an ID or a phone number is required.');
    }
    $params = [];
    if ($id !== '') {
      $params['id'] = $id;
    }
    if ($phoneNumber !== '') {
      $params['phone_number'] = $phoneNumber;
    }
    return $this->rpc->GetPhoneNumber(
      $this->sipAdminAuthHeader(),
      new GetPhoneNumberRequest($params)
    );
  }

  /**
   * Update a phone number.
   *
   * Only the values given are changed; pass at least a dispatch rule ID or a
   * name.
   *
   * @param string|null $sipDispatchRuleId
   *   Optional, the SIP dispatch rule ID to assign. An empty string clears
   *   the phone number's dispatch rule association; NULL leaves it unchanged.
   * @param string $id
   *   Optional, the phone number ID.
   * @param string $phoneNumber
   *   Optional, the phone number string.
   * @param string|null $name
   *   Optional, a human-readable name for the phone number. NULL leaves it
   *   unchanged.
   *
   * @return \Livekit\UpdatePhoneNumberResponse
   *   The response containing the updated phone number.
   *
   * @throws \Exception
   */
  public function updatePhoneNumber(
    ?string $sipDispatchRuleId = NULL,
    string $id = '',
    string $phoneNumber = '',
    ?string $name = NULL
  ): UpdatePhoneNumberResponse {
    if ($id === '' && $phoneNumber === '') {
      throw new \Exception('Either an ID or a phone number is required.');
    }
    if ($sipDispatchRuleId === NULL && $name === NULL) {
      throw new \Exception('Either a SIP dispatch rule ID or a name is required.');
    }
    $params = [];
    if ($sipDispatchRuleId !== NULL) {
      $params['sip_dispatch_rule_id'] = $sipDispatchRuleId;
    }
    if ($name !== NULL) {
      $params['name'] = $name;
    }
    if ($id !== '') {
      $params['id'] = $id;
    }
    if ($phoneNumber !== '') {
      $params['phone_number'] = $phoneNumber;
    }
    return $this->rpc->UpdatePhoneNumber(
      $this->sipAdminAuthHeader(),
      new UpdatePhoneNumberRequest($params)
    );
  }

  /**
   * Release one or more phone numbers.
   *
   * @param string[] $ids
   *   Optional, the phone number IDs to release.
   * @param string[] $phoneNumbers
   *   Optional, the phone number strings to release.
   *
   * @return \Livekit\ReleasePhoneNumbersResponse
   *   The release response.
   *
   * @throws \Exception
   */
  public function releasePhoneNumbers(
    array $ids = [],
    array $phoneNumbers = []
  ): ReleasePhoneNumbersResponse {
    if (empty($ids) && empty($phoneNumbers)) {
      throw new \Exception('Either IDs or phone numbers are required.');
    }
    return $this->rpc->ReleasePhoneNumbers(
      $this->sipAdminAuthHeader(),
      new ReleasePhoneNumbersRequest([
        'ids' => $ids,
        'phone_numbers' => $phoneNumbers,
      ])
    );
  }

}
