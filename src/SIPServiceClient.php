<?php

namespace Agence104\LiveKit;

use Livekit\CreateSIPDispatchRuleRequest;
use Livekit\CreateSIPInboundTrunkRequest;
use Livekit\CreateSIPOutboundTrunkRequest;
use Livekit\CreateSIPParticipantRequest;
use Livekit\DeleteSIPDispatchRuleRequest;
use Livekit\DeleteSIPTrunkRequest;
use Livekit\GetSIPInboundTrunkRequest;
use Livekit\GetSIPInboundTrunkResponse;
use Livekit\GetSIPOutboundTrunkRequest;
use Livekit\GetSIPOutboundTrunkResponse;
use Livekit\ListSIPDispatchRuleRequest;
use Livekit\ListSIPDispatchRuleResponse;
use Livekit\ListSIPInboundTrunkRequest;
use Livekit\ListSIPInboundTrunkResponse;
use Livekit\ListSIPOutboundTrunkRequest;
use Livekit\ListSIPOutboundTrunkResponse;
use Livekit\ListSIPTrunkRequest;
use Livekit\ListSIPTrunkResponse;
use Livekit\Pagination;
use Livekit\SIPClient as LKSIPClient;
use Livekit\SIPDispatchRuleInfo;
use Livekit\SIPDispatchRuleUpdate;
use Livekit\SIPInboundTrunkInfo;
use Livekit\SIPInboundTrunkUpdate;
use Livekit\SIPOutboundConfig;
use Livekit\SIPOutboundTrunkInfo;
use Livekit\SIPOutboundTrunkUpdate;
use Livekit\SIPParticipantInfo;
use Livekit\SIPTrunkInfo;
use Livekit\TransferSIPParticipantRequest;
use Livekit\TransferSIPParticipantResponse;
use Livekit\UpdateSIPDispatchRuleRequest;
use Livekit\UpdateSIPInboundTrunkRequest;
use Livekit\UpdateSIPOutboundTrunkRequest;
use Psr\Http\Client\ClientInterface;

/**
 * Define the SIP service client.
 */
class SIPServiceClient extends BaseServiceClient {

  /**
   * The Twirp RPC adapter for client implementation.
   */
  protected LKSIPClient $rpc;

  /**
   * {@inheritdoc}
   */
  public function __construct(?string $host = NULL, ?string $apiKey = NULL, ?string $apiSecret = NULL, ?ClientInterface $httpClient = NULL) {
    parent::__construct($host, $apiKey, $apiSecret, $httpClient);
    $this->rpc = new LKSIPClient($this->host, $this->httpClient);
  }

  /**
   * Create a SIP inbound trunk.
   *
   * @param \Livekit\SIPInboundTrunkInfo $trunk
   *   The inbound trunk configuration. Trunk ID is ignored.
   *
   * @return \Livekit\SIPInboundTrunkInfo
   *   The created inbound trunk.
   */
  public function createSIPInboundTrunk(SIPInboundTrunkInfo $trunk): SIPInboundTrunkInfo {
    return $this->rpc->CreateSIPInboundTrunk(
      $this->sipAdminAuthHeader(),
      new CreateSIPInboundTrunkRequest([
        'trunk' => $trunk,
      ])
    );
  }

  /**
   * Create a SIP outbound trunk.
   *
   * @param \Livekit\SIPOutboundTrunkInfo $trunk
   *   The outbound trunk configuration. Trunk ID is ignored.
   *
   * @return \Livekit\SIPOutboundTrunkInfo
   *   The created outbound trunk.
   */
  public function createSIPOutboundTrunk(SIPOutboundTrunkInfo $trunk): SIPOutboundTrunkInfo {
    return $this->rpc->CreateSIPOutboundTrunk(
      $this->sipAdminAuthHeader(),
      new CreateSIPOutboundTrunkRequest([
        'trunk' => $trunk,
      ])
    );
  }

  /**
   * Update a SIP inbound trunk, replacing it or changing some fields.
   *
   * @param string $sipTrunkId
   *   The SIP trunk ID to update.
   * @param \Livekit\SIPInboundTrunkInfo|\Livekit\SIPInboundTrunkUpdate $trunk
   *   The new inbound trunk configuration, or a SIPInboundTrunkUpdate that changes only the
   *   fields it sets.
   *
   * @return \Livekit\SIPInboundTrunkInfo
   *   The updated inbound trunk.
   */
  public function updateSIPInboundTrunk(string $sipTrunkId, SIPInboundTrunkInfo|SIPInboundTrunkUpdate $trunk): SIPInboundTrunkInfo {
    return $this->rpc->UpdateSIPInboundTrunk(
      $this->sipAdminAuthHeader(),
      new UpdateSIPInboundTrunkRequest([
        'sip_trunk_id' => $sipTrunkId,
        ($trunk instanceof SIPInboundTrunkUpdate ? 'update' : 'replace') => $trunk,
      ])
    );
  }

  /**
   * Update a SIP outbound trunk, replacing it or changing some fields.
   *
   * @param string $sipTrunkId
   *   The SIP trunk ID to update.
   * @param \Livekit\SIPOutboundTrunkInfo|\Livekit\SIPOutboundTrunkUpdate $trunk
   *   The new outbound trunk configuration, or a SIPOutboundTrunkUpdate that changes only the
   *   fields it sets.
   *
   * @return \Livekit\SIPOutboundTrunkInfo
   *   The updated outbound trunk.
   */
  public function updateSIPOutboundTrunk(string $sipTrunkId, SIPOutboundTrunkInfo|SIPOutboundTrunkUpdate $trunk): SIPOutboundTrunkInfo {
    return $this->rpc->UpdateSIPOutboundTrunk(
      $this->sipAdminAuthHeader(),
      new UpdateSIPOutboundTrunkRequest([
        'sip_trunk_id' => $sipTrunkId,
        ($trunk instanceof SIPOutboundTrunkUpdate ? 'update' : 'replace') => $trunk,
      ])
    );
  }

  /**
   * Get a SIP inbound trunk by ID.
   *
   * @param string $sipTrunkId
   *   The SIP trunk ID.
   *
   * @return \Livekit\GetSIPInboundTrunkResponse
   *   The response containing the inbound trunk.
   */
  public function getSIPInboundTrunk(string $sipTrunkId): GetSIPInboundTrunkResponse {
    return $this->rpc->GetSIPInboundTrunk(
      $this->sipAdminAuthHeader(),
      new GetSIPInboundTrunkRequest([
        'sip_trunk_id' => $sipTrunkId,
      ])
    );
  }

  /**
   * Get a SIP outbound trunk by ID.
   *
   * @param string $sipTrunkId
   *   The SIP trunk ID.
   *
   * @return \Livekit\GetSIPOutboundTrunkResponse
   *   The response containing the outbound trunk.
   */
  public function getSIPOutboundTrunk(string $sipTrunkId): GetSIPOutboundTrunkResponse {
    return $this->rpc->GetSIPOutboundTrunk(
      $this->sipAdminAuthHeader(),
      new GetSIPOutboundTrunkRequest([
        'sip_trunk_id' => $sipTrunkId,
      ])
    );
  }

  /**
   * List SIP inbound trunks.
   *
   * @param array $trunkIds
   *   Optional, filter by trunk IDs.
   * @param array $numbers
   *   Optional, filter by numbers (including wildcard trunks).
   * @param string $afterId
   *   Optional, only list trunks whose ID is greater than this one; pass the
   *   last ID of the previous page to get the next page.
   * @param int|null $limit
   *   Optional, maximum number of trunks to return.
   *
   * @return \Livekit\ListSIPInboundTrunkResponse
   *   The list of inbound trunks.
   */
  public function listSIPInboundTrunk(
    array $trunkIds = [],
    array $numbers = [],
    string $afterId = '',
    ?int $limit = NULL
  ): ListSIPInboundTrunkResponse {
    $params = [
      'trunk_ids' => $trunkIds,
      'numbers' => $numbers,
    ];
    $page = $this->pagination($afterId, $limit);
    if ($page !== NULL) {
      $params['page'] = $page;
    }
    return $this->rpc->ListSIPInboundTrunk(
      $this->sipAdminAuthHeader(),
      new ListSIPInboundTrunkRequest($params)
    );
  }

  /**
   * List SIP outbound trunks.
   *
   * @param array $trunkIds
   *   Optional, filter by trunk IDs.
   * @param array $numbers
   *   Optional, filter by numbers (including wildcard trunks).
   * @param string $afterId
   *   Optional, only list trunks whose ID is greater than this one; pass the
   *   last ID of the previous page to get the next page.
   * @param int|null $limit
   *   Optional, maximum number of trunks to return.
   *
   * @return \Livekit\ListSIPOutboundTrunkResponse
   *   The list of outbound trunks.
   */
  public function listSIPOutboundTrunk(
    array $trunkIds = [],
    array $numbers = [],
    string $afterId = '',
    ?int $limit = NULL
  ): ListSIPOutboundTrunkResponse {
    $params = [
      'trunk_ids' => $trunkIds,
      'numbers' => $numbers,
    ];
    $page = $this->pagination($afterId, $limit);
    if ($page !== NULL) {
      $params['page'] = $page;
    }
    return $this->rpc->ListSIPOutboundTrunk(
      $this->sipAdminAuthHeader(),
      new ListSIPOutboundTrunkRequest($params)
    );
  }

  /**
   * Delete a SIP trunk by ID.
   *
   * @param string $sipTrunkId
   *   The SIP trunk ID to delete.
   *
   * @return \Livekit\SIPTrunkInfo
   *   The deleted trunk info.
   */
  public function deleteSIPTrunk(string $sipTrunkId): SIPTrunkInfo {
    return $this->rpc->DeleteSIPTrunk(
      $this->sipAdminAuthHeader(),
      new DeleteSIPTrunkRequest([
        'sip_trunk_id' => $sipTrunkId,
      ])
    );
  }

  /**
   * Create a SIP dispatch rule.
   *
   * @param \Livekit\SIPDispatchRuleInfo $dispatchRule
   *   The dispatch rule configuration. Rule ID is ignored.
   *
   * @return \Livekit\SIPDispatchRuleInfo
   *   The created dispatch rule.
   */
  public function createSIPDispatchRule(SIPDispatchRuleInfo $dispatchRule): SIPDispatchRuleInfo {
    return $this->rpc->CreateSIPDispatchRule(
      $this->sipAdminAuthHeader(),
      new CreateSIPDispatchRuleRequest([
        'dispatch_rule' => $dispatchRule,
      ])
    );
  }

  /**
   * Update a SIP dispatch rule, replacing it or changing some fields.
   *
   * @param string $sipDispatchRuleId
   *   The SIP dispatch rule ID to update.
   * @param \Livekit\SIPDispatchRuleInfo|\Livekit\SIPDispatchRuleUpdate $dispatchRule
   *   The new dispatch rule configuration, or a SIPDispatchRuleUpdate that changes only the
   *   fields it sets.
   *
   * @return \Livekit\SIPDispatchRuleInfo
   *   The updated dispatch rule.
   */
  public function updateSIPDispatchRule(string $sipDispatchRuleId, SIPDispatchRuleInfo|SIPDispatchRuleUpdate $dispatchRule): SIPDispatchRuleInfo {
    return $this->rpc->UpdateSIPDispatchRule(
      $this->sipAdminAuthHeader(),
      new UpdateSIPDispatchRuleRequest([
        'sip_dispatch_rule_id' => $sipDispatchRuleId,
        ($dispatchRule instanceof SIPDispatchRuleUpdate ? 'update' : 'replace') => $dispatchRule,
      ])
    );
  }

  /**
   * List SIP dispatch rules.
   *
   * @param array $dispatchRuleIds
   *   Optional, filter by dispatch rule IDs.
   * @param array $trunkIds
   *   Optional, filter by trunk IDs (including wildcard rules).
   * @param string $afterId
   *   Optional, only list rules whose ID is greater than this one; pass the
   *   last ID of the previous page to get the next page.
   * @param int|null $limit
   *   Optional, maximum number of rules to return.
   *
   * @return \Livekit\ListSIPDispatchRuleResponse
   *   The list of dispatch rules.
   */
  public function listSIPDispatchRule(
    array $dispatchRuleIds = [],
    array $trunkIds = [],
    string $afterId = '',
    ?int $limit = NULL
  ): ListSIPDispatchRuleResponse {
    $params = [
      'dispatch_rule_ids' => $dispatchRuleIds,
      'trunk_ids' => $trunkIds,
    ];
    $page = $this->pagination($afterId, $limit);
    if ($page !== NULL) {
      $params['page'] = $page;
    }
    return $this->rpc->ListSIPDispatchRule(
      $this->sipAdminAuthHeader(),
      new ListSIPDispatchRuleRequest($params)
    );
  }

  /**
   * Delete a SIP dispatch rule by ID.
   *
   * @param string $sipDispatchRuleId
   *   The SIP dispatch rule ID to delete.
   *
   * @return \Livekit\SIPDispatchRuleInfo
   *   The deleted dispatch rule info.
   */
  public function deleteSIPDispatchRule(string $sipDispatchRuleId): SIPDispatchRuleInfo {
    return $this->rpc->DeleteSIPDispatchRule(
      $this->sipAdminAuthHeader(),
      new DeleteSIPDispatchRuleRequest([
        'sip_dispatch_rule_id' => $sipDispatchRuleId,
      ])
    );
  }

  /**
   * Create a SIP participant (make an outbound SIP call).
   *
   * @param string $sipTrunkId
   *   The SIP trunk ID to use for the call.
   * @param string $sipCallTo
   *   The number to dial via SIP.
   * @param string $roomName
   *   The LiveKit room to connect this participant to.
   * @param \Agence104\LiveKit\SIPParticipantOptions|null $options
   *   Optional, additional options for the participant.
   * @param \Livekit\SIPOutboundConfig|null $trunk
   *   Optional, outbound trunk configuration override.
   *
   * @return \Livekit\SIPParticipantInfo
   *   The created SIP participant.
   */
  public function createSIPParticipant(
    string $sipTrunkId,
    string $sipCallTo,
    string $roomName,
    ?SIPParticipantOptions $options = NULL,
    ?SIPOutboundConfig $trunk = NULL
  ): SIPParticipantInfo {
    $data = [
      'sip_trunk_id' => $sipTrunkId,
      'sip_call_to' => $sipCallTo,
      'room_name' => $roomName,
    ];

    if ($trunk !== NULL) {
      $data['trunk'] = $trunk;
    }

    if ($options !== NULL) {
      $data += $options->getData();
    }

    return $this->rpc->CreateSIPParticipant(
      $this->sipCallAuthHeader(),
      new CreateSIPParticipantRequest($data)
    );
  }

  /**
   * Transfer a SIP participant to a different destination.
   *
   * @param string $roomName
   *   The room name of the participant.
   * @param string $participantIdentity
   *   The identity of the participant to transfer.
   * @param string $transferTo
   *   The SIP destination to transfer to.
   * @param \Agence104\LiveKit\SIPTransferOptions|null $options
   *   Optional, additional options for the transfer.
   *
   * @return \Livekit\TransferSIPParticipantResponse
   *   The transfer outcome: the transfer ID, its status and reason, and the
   *   SIP status when the outcome was reported by a SIP response.
   */
  public function transferSIPParticipant(
    string $roomName,
    string $participantIdentity,
    string $transferTo,
    ?SIPTransferOptions $options = NULL
  ): TransferSIPParticipantResponse {
    $data = [
      'room_name' => $roomName,
      'participant_identity' => $participantIdentity,
      'transfer_to' => $transferTo,
    ];

    if ($options !== NULL) {
      $data += $options->getData();
    }

    $videoGrant = (new VideoGrant())
      ->setRoomAdmin()
      ->setRoomName($roomName);
    $sipGrant = (new SIPGrant())->setCall();

    return $this->rpc->TransferSIPParticipant(
      $this->authHeader($videoGrant, $sipGrant),
      new TransferSIPParticipantRequest($data)
    );
  }

  /**
   * List all SIP trunks.
   *
   * @deprecated Use listSIPInboundTrunk() or listSIPOutboundTrunk() instead.
   *
   * @param string $afterId
   *   Optional, only list trunks whose ID is greater than this one.
   * @param int|null $limit
   *   Optional, maximum number of trunks to return.
   *
   * @return \Livekit\ListSIPTrunkResponse
   *   The list of SIP trunks.
   */
  public function listSIPTrunk(string $afterId = '', ?int $limit = NULL): ListSIPTrunkResponse {
    $params = [];
    $page = $this->pagination($afterId, $limit);
    if ($page !== NULL) {
      $params['page'] = $page;
    }
    return $this->rpc->ListSIPTrunk(
      $this->sipAdminAuthHeader(),
      new ListSIPTrunkRequest($params)
    );
  }

  /**
   * Builds the pagination message for the SIP list requests.
   *
   * @param string $afterId
   *   Only list entities whose ID is greater than this one.
   * @param int|null $limit
   *   Maximum number of entities to return.
   *
   * @return \Livekit\Pagination|null
   *   The pagination message, or NULL when neither value was given.
   */
  private function pagination(string $afterId, ?int $limit): ?Pagination {
    if ($afterId === '' && $limit === NULL) {
      return NULL;
    }
    $params = [];
    if ($afterId !== '') {
      $params['after_id'] = $afterId;
    }
    if ($limit !== NULL) {
      $params['limit'] = $limit;
    }
    return new Pagination($params);
  }

  /**
   * Generates the auth header for SIP call operations.
   *
   * @return array
   *   The authorization context.
   */
  private function sipCallAuthHeader(): array {
    $sipGrant = (new SIPGrant())->setCall();
    return $this->authHeader(sipGrant: $sipGrant);
  }

}
