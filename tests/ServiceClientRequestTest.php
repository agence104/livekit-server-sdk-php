<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\AgentDispatchServiceClient;
use Agence104\LiveKit\AgentSimulationServiceClient;
use Agence104\LiveKit\ConnectorServiceClient;
use Agence104\LiveKit\EgressServiceClient;
use Agence104\LiveKit\EncodedOutputs;
use Agence104\LiveKit\IngressServiceClient;
use Agence104\LiveKit\PhoneNumberServiceClient;
use Agence104\LiveKit\RoomAgentDispatch;
use Agence104\LiveKit\RoomConfiguration;
use Agence104\LiveKit\RoomCreateOptions;
use Agence104\LiveKit\RoomServiceClient;
use Agence104\LiveKit\SimulationRunOptions;
use Agence104\LiveKit\SimulationScenario;
use Agence104\LiveKit\SIPParticipantOptions;
use Agence104\LiveKit\SIPServiceClient;
use Agence104\LiveKit\SIPTransferOptions;
use Agence104\LiveKit\TwilioCallOptions;
use Agence104\LiveKit\WhatsAppCallOptions;
use Google\Protobuf\Internal\Message;
use GuzzleHttp\Psr7\Response;
use Livekit\ConnectTwilioCallRequest;
use Livekit\ConnectTwilioCallRequest\TwilioCallDirection;
use Livekit\CreateAgentDispatchRequest;
use Livekit\CreateIngressRequest;
use Livekit\CreateRoomRequest;
use Livekit\CreateSIPParticipantRequest;
use Livekit\Destination;
use Livekit\DialWhatsAppCallRequest;
use Livekit\DirectFileOutput;
use Livekit\EncodedFileOutput;
use Livekit\EncodedFileType;
use Livekit\EncodingOptions;
use Livekit\EncodingOptionsPreset;
use Livekit\ImageOutput;
use Livekit\IngressInput;
use Livekit\JobRestartPolicy;
use Livekit\ListIngressRequest;
use Livekit\ParticipantEgressRequest;
use Livekit\RoomAgentDispatch as LKRoomAgentDispatch;
use Livekit\RoomCompositeEgressRequest;
use Livekit\Scenario;
use Livekit\SegmentedFileOutput;
use Livekit\SegmentedFileProtocol;
use Livekit\SendDataRequest;
use Livekit\SessionDescription;
use Livekit\SimulationMode;
use Livekit\SimulationRun;
use Livekit\SIPDialtone;
use Livekit\SIPDispatchRuleUpdate;
use Livekit\SIPHeaderOptions;
use Livekit\SIPInboundTrunkInfo;
use Livekit\SIPInboundTrunkUpdate;
use Livekit\SIPMediaConfig;
use Livekit\SIPMediaEncryption;
use Livekit\SIPNamedDest;
use Livekit\SIPOutboundTrunkUpdate;
use Livekit\SIPRequestDest;
use Livekit\StreamDestination;
use Livekit\StreamOutput;
use Livekit\TrackCompositeEgressRequest;
use Livekit\TrackEgressRequest;
use Livekit\TransferSIPParticipantRequest;
use Livekit\UpdateIngressRequest;
use Livekit\UpdatePhoneNumberRequest;
use Livekit\UpdateSIPDispatchRuleRequest;
use Livekit\UpdateSIPInboundTrunkRequest;
use Livekit\UpdateSIPOutboundTrunkRequest;
use Livekit\UpdateStreamRequest;
use Livekit\WebEgressRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Checks the requests the service clients send, without a server.
 *
 * Each client's generated Twirp client is swapped for one whose HTTP client
 * records the request and answers with an empty message, so the wrapper and
 * generated code run unchanged. proto3 optional fields carry a presence bit:
 * sending one, even as FALSE or an empty string, sets it on the server, so
 * these tests assert that unset arguments are left out of the request.
 */
class ServiceClientRequestTest extends TestCase {

  /**
   * The HTTP client recording the requests sent.
   */
  private ClientInterface $http;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->http = new class() implements ClientInterface {

      /**
       * The requests sent, oldest first.
       *
       * @var \Psr\Http\Message\RequestInterface[]
       */
      public array $sent = [];

      /**
       * {@inheritdoc}
       */
      public function sendRequest(RequestInterface $request): ResponseInterface {
        $this->sent[] = $request;
        return new Response(200, ['Content-Type' => 'application/protobuf'], '');
      }

    };
  }

  /**
   * Swaps the client's generated Twirp client for a recording one.
   *
   * @param object $client
   *   The service client.
   *
   * @return object
   *   The same service client.
   */
  private function record(object $client): object {
    $property = new \ReflectionProperty($client, 'rpc');
    $rpcClass = $property->getType()->getName();
    $property->setValue($client, new $rpcClass('http://localhost', $this->http));
    return $client;
  }

  /**
   * Returns the last request sent.
   *
   * @return \Psr\Http\Message\RequestInterface
   *   The request.
   */
  private function lastHttpRequest(): RequestInterface {
    $this->assertNotEmpty($this->http->sent, 'No request was sent.');
    return end($this->http->sent);
  }

  /**
   * Decodes the last request sent.
   *
   * @param string $class
   *   The request message class.
   *
   * @return \Google\Protobuf\Internal\Message
   *   The decoded request.
   */
  private function lastRequest(string $class): Message {
    /** @var \Google\Protobuf\Internal\Message $message */
    $message = new $class();
    $message->mergeFromString((string) $this->lastHttpRequest()->getBody());
    return $message;
  }

  /**
   * Returns the claims of the token the last request was signed with.
   *
   * @return array
   *   The decoded claims; the signature is not checked.
   */
  private function lastAuthClaims(): array {
    $header = $this->lastHttpRequest()->getHeaderLine('Authorization');
    $this->assertStringStartsWith('Bearer ', $header);
    $payload = explode('.', substr($header, 7))[1];
    return json_decode(base64_decode(strtr($payload, '-_', '+/')), TRUE);
  }

  /**
   * Creates a service client with test credentials.
   *
   * @param string $class
   *   The service client class.
   *
   * @return object
   *   The recording service client.
   */
  private function client(string $class): object {
    return $this->record(new $class('http://localhost', 'test-key', 'test-secret-test-secret-test-secret'));
  }

  /**
   * Tests that an ingress update leaves the flags it was not given unset.
   */
  public function testUpdateIngressLeavesUnsetFlagsOut(): void {
    $this->client(IngressServiceClient::class)->updateIngress('IN_1', 'renamed');

    /** @var \Livekit\UpdateIngressRequest $request */
    $request = $this->lastRequest(UpdateIngressRequest::class);
    $this->assertSame('renamed', $request->getName());
    $this->assertFalse($request->hasBypassTranscoding());
    $this->assertFalse($request->hasEnableTranscoding());
    $this->assertFalse($request->hasEnabled());
  }

  /**
   * Tests that an ingress update sends the flags it was given, FALSE too.
   */
  public function testUpdateIngressSendsGivenFlags(): void {
    $this->client(IngressServiceClient::class)->updateIngress(
      'IN_1',
      bypassTranscoding: FALSE,
      participantMetadata: '{"role":"stream"}',
      enableTranscoding: FALSE,
      enabled: FALSE
    );

    /** @var \Livekit\UpdateIngressRequest $request */
    $request = $this->lastRequest(UpdateIngressRequest::class);
    $this->assertTrue($request->hasBypassTranscoding());
    $this->assertFalse($request->getBypassTranscoding());
    $this->assertTrue($request->hasEnableTranscoding());
    $this->assertFalse($request->getEnableTranscoding());
    $this->assertTrue($request->hasEnabled());
    $this->assertFalse($request->getEnabled());
    $this->assertSame('{"role":"stream"}', $request->getParticipantMetadata());
  }

  /**
   * Tests the optional ingress creation fields.
   */
  public function testCreateIngressOptionalFields(): void {
    $client = $this->client(IngressServiceClient::class);

    $client->createIngress(IngressInput::WHIP_INPUT, 'my-ingress');
    /** @var \Livekit\CreateIngressRequest $request */
    $request = $this->lastRequest(CreateIngressRequest::class);
    $this->assertFalse($request->hasEnableTranscoding());
    $this->assertFalse($request->hasEnabled());

    $client->createIngress(
      IngressInput::WHIP_INPUT,
      'my-ingress',
      participantMetadata: '{"role":"stream"}',
      enableTranscoding: TRUE,
      enabled: FALSE
    );
    $request = $this->lastRequest(CreateIngressRequest::class);
    $this->assertSame('{"role":"stream"}', $request->getParticipantMetadata());
    $this->assertTrue($request->getEnableTranscoding());
    $this->assertTrue($request->hasEnabled());
    $this->assertFalse($request->getEnabled());
  }

  /**
   * Tests that ingress listing sends the page token only when given.
   */
  public function testListIngressPageToken(): void {
    $client = $this->client(IngressServiceClient::class);

    $client->listIngress('my-room');
    /** @var \Livekit\ListIngressRequest $request */
    $request = $this->lastRequest(ListIngressRequest::class);
    $this->assertFalse($request->hasPageToken());

    $client->listIngress('my-room', pageToken: 'next-page');
    $request = $this->lastRequest(ListIngressRequest::class);
    $this->assertSame('next-page', $request->getPageToken()->getToken());
  }

  /**
   * Tests that a data message without a topic carries no topic.
   */
  public function testSendDataTopic(): void {
    $client = $this->client(RoomServiceClient::class);

    $client->sendData('my-room', 'payload', 0);
    /** @var \Livekit\SendDataRequest $request */
    $request = $this->lastRequest(SendDataRequest::class);
    $this->assertFalse($request->hasTopic());

    $client->sendData('my-room', 'payload', 0, [], 'chat');
    $request = $this->lastRequest(SendDataRequest::class);
    $this->assertSame('chat', $request->getTopic());
  }

  /**
   * Tests that room creation calls the CreateRoom endpoint.
   */
  public function testCreateRoomEndpoint(): void {
    $this->client(RoomServiceClient::class)->createRoom(new RoomCreateOptions(['name' => 'my-room']));

    $this->assertSame('/twirp/livekit.RoomService/CreateRoom', $this->lastHttpRequest()->getUri()->getPath());
  }

  /**
   * Tests renaming a phone number without touching its dispatch rule.
   */
  public function testUpdatePhoneNumberName(): void {
    $this->client(PhoneNumberServiceClient::class)->updatePhoneNumber(id: 'PN_1', name: 'Front desk');

    /** @var \Livekit\UpdatePhoneNumberRequest $request */
    $request = $this->lastRequest(UpdatePhoneNumberRequest::class);
    $this->assertSame('PN_1', $request->getId());
    $this->assertSame('Front desk', $request->getName());
    $this->assertFalse($request->hasSipDispatchRuleId());
  }

  /**
   * Tests that an empty dispatch rule ID is sent, to clear the association.
   */
  public function testUpdatePhoneNumberClearsDispatchRule(): void {
    $this->client(PhoneNumberServiceClient::class)->updatePhoneNumber('', 'PN_1');

    /** @var \Livekit\UpdatePhoneNumberRequest $request */
    $request = $this->lastRequest(UpdatePhoneNumberRequest::class);
    $this->assertTrue($request->hasSipDispatchRuleId());
    $this->assertSame('', $request->getSipDispatchRuleId());
    $this->assertFalse($request->hasName());
  }

  /**
   * Tests that a phone number update needs something to change.
   */
  public function testUpdatePhoneNumberRequiresAChange(): void {
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Either a SIP dispatch rule ID or a name is required.');
    $this->client(PhoneNumberServiceClient::class)->updatePhoneNumber(id: 'PN_1');
  }

  /**
   * Tests the simulation run mode filter on listing and counting.
   */
  public function testSimulationRunModeFilter(): void {
    $client = $this->client(AgentSimulationServiceClient::class);

    $client->listSimulationRuns('proj');
    /** @var \Livekit\SimulationRun\PBList\Request $list */
    $list = $this->lastRequest(SimulationRun\PBList\Request::class);
    $this->assertFalse($list->hasMode());

    $client->listSimulationRuns('proj', mode: SimulationMode::SIMULATION_MODE_AUDIO);
    $list = $this->lastRequest(SimulationRun\PBList\Request::class);
    $this->assertSame(SimulationMode::SIMULATION_MODE_AUDIO, $list->getMode());

    $client->countSimulationRuns('proj', 1700000000, 1700086400);
    /** @var \Livekit\SimulationRun\Counts\Request $counts */
    $counts = $this->lastRequest(SimulationRun\Counts\Request::class);
    $this->assertFalse($counts->hasMode());

    // An explicit zero value is a filter too, so it must still be sent.
    $client->countSimulationRuns('proj', 1700000000, 1700086400, mode: SimulationMode::SIMULATION_MODE_UNSPECIFIED);
    $counts = $this->lastRequest(SimulationRun\Counts\Request::class);
    $this->assertTrue($counts->hasMode());
    $this->assertSame(SimulationMode::SIMULATION_MODE_UNSPECIFIED, $counts->getMode());
  }

  /**
   * Tests that the CI details, sampling and scenario IDs reach the request.
   */
  public function testCreateSimulationRunWithSamplingAndCi(): void {
    $options = new SimulationRunOptions([
      'project_id' => 'proj',
      'agent_name' => 'my-agent',
      'scenario_group_name' => 'smoke-tests',
      'scenario_group_id' => 'SCNG_123',
      'scenarios' => [
        (new SimulationScenario())->setId('SCN_1')->setLabel('Greeting'),
      ],
      // Nested arrays accept snake_case and camelCase keys.
      'ci' => ['provider' => 'github_actions', 'commitSha' => 'abc123', 'run_url' => 'https://ci.example.com/1'],
      'sampling' => ['samples' => 3, 'passRate' => 0.67],
    ]);
    $this->client(AgentSimulationServiceClient::class)->createSimulationRun($options);

    /** @var \Livekit\SimulationRun\Create\Request $request */
    $request = $this->lastRequest(SimulationRun\Create\Request::class);
    $this->assertSame('SCNG_123', $request->getScenarioGroup()->getId());
    $this->assertSame('SCN_1', $request->getScenarioGroup()->getScenarios()[0]->getId());
    $this->assertSame('github_actions', $request->getCi()->getProvider());
    $this->assertSame('abc123', $request->getCi()->getCommitSha());
    $this->assertSame('https://ci.example.com/1', $request->getCi()->getRunUrl());
    $this->assertSame(3, $request->getSampling()->getSamples());
    $this->assertEqualsWithDelta(0.67, $request->getSampling()->getPassRate(), 0.0001);
  }

  /**
   * Tests that a scenario created from a session can be run as is.
   */
  public function testCreateSimulationRunWithSessionScenario(): void {
    $scenario = new Scenario(['label' => 'From session', 'instructions' => 'Say hello.']);
    $options = (new SimulationRunOptions())
      ->setProjectId('proj')
      ->setAgentName('my-agent')
      ->setScenarios([$scenario, ['label' => 'Inline']]);
    $this->client(AgentSimulationServiceClient::class)->createSimulationRun($options);

    /** @var \Livekit\SimulationRun\Create\Request $request */
    $request = $this->lastRequest(SimulationRun\Create\Request::class);
    $scenarios = $request->getScenarioGroup()->getScenarios();
    $this->assertSame('From session', $scenarios[0]->getLabel());
    $this->assertSame('Say hello.', $scenarios[0]->getInstructions());
    $this->assertSame('Inline', $scenarios[1]->getLabel());
  }

  /**
   * Tests that a run without CI details or sampling sends neither.
   */
  public function testCreateSimulationRunWithoutSamplingOrCi(): void {
    $options = (new SimulationRunOptions())
      ->setProjectId('proj')
      ->setAgentName('my-agent')
      ->setNumSimulations(2);
    $this->client(AgentSimulationServiceClient::class)->createSimulationRun($options);

    /** @var \Livekit\SimulationRun\Create\Request $request */
    $request = $this->lastRequest(SimulationRun\Create\Request::class);
    $this->assertFalse($request->hasCi());
    $this->assertFalse($request->hasSampling());
    $this->assertFalse($request->hasScenarioGroup());
  }

  /**
   * Tests that sampling is refused without inline scenarios.
   */
  public function testSamplingRequiresScenarios(): void {
    $options = (new SimulationRunOptions())
      ->setProjectId('proj')
      ->setAgentName('my-agent')
      ->setNumSimulations(2)
      ->setSampling(new SimulationRun\SamplingOptions(['samples' => 3, 'pass_rate' => 1.0]));

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Sampling requires inline scenarios.');
    $options->getData();
  }

  /**
   * Tests that the simulation's SIP, deployment and persona options are sent.
   */
  public function testCreateSimulationRunWithSipAndDeployment(): void {
    $options = new SimulationRunOptions([
      'project_id' => 'proj',
      'agent_name' => 'my-agent',
      'num_simulations' => 1,
      'mode' => SimulationMode::SIMULATION_MODE_AUDIO,
      'sip_call_to' => '+15105550100',
      'sipTrunkId' => 'ST_1',
      'sip_number' => '+15105550199',
      'deployment' => 'staging',
      'personaModel' => 'persona-model-1',
    ]);
    $this->client(AgentSimulationServiceClient::class)->createSimulationRun($options);

    /** @var \Livekit\SimulationRun\Create\Request $request */
    $request = $this->lastRequest(SimulationRun\Create\Request::class);
    $this->assertSame('+15105550100', $request->getSipCallTo());
    $this->assertSame('ST_1', $request->getSipTrunkId());
    $this->assertSame('+15105550199', $request->getSipNumber());
    $this->assertSame('staging', $request->getDeployment());
    $this->assertSame('persona-model-1', $request->getPersonaModel());
  }

  /**
   * Tests that a stream update sends added destinations with their IDs.
   */
  public function testUpdateStreamWithDestinations(): void {
    $this->client(EgressServiceClient::class)->updateStream(
      'EG_1',
      ['rtmp://a.example.com/live/1'],
      [],
      [
        new StreamDestination(['id' => 'youtube', 'url' => 'rtmp://b.example.com/live/2']),
        ['id' => 'twitch', 'url' => 'rtmp://c.example.com/live/3'],
      ]
    );

    /** @var \Livekit\UpdateStreamRequest $request */
    $request = $this->lastRequest(UpdateStreamRequest::class);
    $this->assertSame(['rtmp://a.example.com/live/1'], iterator_to_array($request->getAddOutputUrls()));
    $destinations = $request->getAddDestinations();
    $this->assertCount(2, $destinations);
    $this->assertSame('youtube', $destinations[0]->getId());
    $this->assertSame('rtmp://b.example.com/live/2', $destinations[0]->getUrl());
    $this->assertSame('twitch', $destinations[1]->getId());
    $this->assertSame('rtmp://c.example.com/live/3', $destinations[1]->getUrl());
  }

  /**
   * Tests that a stream update without destinations sends none.
   */
  public function testUpdateStreamWithoutDestinations(): void {
    $this->client(EgressServiceClient::class)->updateStream('EG_1', [], ['rtmp://a.example.com/live/1']);

    /** @var \Livekit\UpdateStreamRequest $request */
    $request = $this->lastRequest(UpdateStreamRequest::class);
    $this->assertCount(0, $request->getAddDestinations());
    $this->assertSame(['rtmp://a.example.com/live/1'], iterator_to_array($request->getRemoveOutputUrls()));
  }

  /**
   * Tests that a stream output given only destinations is sent as such.
   */
  public function testRoomCompositeEgressWithStreamDestinations(): void {
    $output = new StreamOutput([
      'destinations' => [new StreamDestination(['id' => 'main', 'url' => 'rtmp://a.example.com/live/1'])],
    ]);
    $this->client(EgressServiceClient::class)->startRoomCompositeEgress('my-room', 'speaker', $output);

    /** @var \Livekit\RoomCompositeEgressRequest $request */
    $request = $this->lastRequest(RoomCompositeEgressRequest::class);
    $this->assertCount(1, $request->getStreamOutputs());
    $this->assertSame('main', $request->getStreamOutputs()[0]->getDestinations()[0]->getId());
    $this->assertFalse($request->hasStream());
  }

  /**
   * Tests that the MCAP file type and HLS fMP4 segments reach the request.
   */
  public function testEgressMcapAndHlsFmp4Outputs(): void {
    $client = $this->client(EgressServiceClient::class);

    $client->startRoomCompositeEgress('my-room', 'speaker', new EncodedFileOutput([
      'file_type' => EncodedFileType::MCAP,
      'filepath' => 'recording.mcap',
    ]));
    /** @var \Livekit\RoomCompositeEgressRequest $request */
    $request = $this->lastRequest(RoomCompositeEgressRequest::class);
    $this->assertSame(EncodedFileType::MCAP, $request->getFileOutputs()[0]->getFileType());

    $client->startRoomCompositeEgress('my-room', 'speaker', new SegmentedFileOutput([
      'protocol' => SegmentedFileProtocol::HLS_FMP4_PROTOCOL,
      'filename_prefix' => 'segments/my-room',
    ]));
    $request = $this->lastRequest(RoomCompositeEgressRequest::class);
    $this->assertSame(SegmentedFileProtocol::HLS_FMP4_PROTOCOL, $request->getSegmentOutputs()[0]->getProtocol());
  }

  /**
   * Tests that an EncodedOutputs image output is sent without segments.
   */
  public function testEncodedOutputsImageWithoutSegments(): void {
    $outputs = (new EncodedOutputs())->setImage(new ImageOutput(['filename_prefix' => 'thumbs/']));
    $this->client(EgressServiceClient::class)->startRoomCompositeEgress('my-room', 'speaker', $outputs);

    /** @var \Livekit\RoomCompositeEgressRequest $request */
    $request = $this->lastRequest(RoomCompositeEgressRequest::class);
    $this->assertCount(1, $request->getImageOutputs());
    $this->assertSame('thumbs/', $request->getImageOutputs()[0]->getFilenamePrefix());
    $this->assertCount(0, $request->getSegmentOutputs());
  }

  /**
   * Tests that the dial tone and source call ID reach a SIP participant request.
   */
  public function testCreateSIPParticipantDialtoneAndSourceCall(): void {
    $options = new SIPParticipantOptions([
      'dialtone' => SIPDialtone::SIP_DIALTONE_AUTO,
      'sip_source_call_id' => 'SCL_123',
    ]);
    $this->client(SIPServiceClient::class)->createSIPParticipant('ST_1', '+15105550100', 'my-room', $options);

    /** @var \Livekit\CreateSIPParticipantRequest $request */
    $request = $this->lastRequest(CreateSIPParticipantRequest::class);
    $this->assertSame(SIPDialtone::SIP_DIALTONE_AUTO, $request->getDialtone());
    $this->assertSame('SCL_123', $request->getSipSourceCallId());
    $this->assertFalse($request->getPlayDialtone());
  }

  /**
   * Tests that the deprecated play dialtone flag is still sent.
   */
  public function testCreateSIPParticipantPlayDialtone(): void {
    $options = (new SIPParticipantOptions())->setPlayDialtone(TRUE);
    $this->client(SIPServiceClient::class)->createSIPParticipant('ST_1', '+15105550100', 'my-room', $options);

    /** @var \Livekit\CreateSIPParticipantRequest $request */
    $request = $this->lastRequest(CreateSIPParticipantRequest::class);
    $this->assertTrue($request->getPlayDialtone());
    $this->assertSame(SIPDialtone::SIP_DIALTONE_DISABLED, $request->getDialtone());
    $this->assertSame('', $request->getSipSourceCallId());
  }

  /**
   * Tests that the dial tone reaches a SIP transfer request.
   */
  public function testTransferSIPParticipantDialtone(): void {
    $options = (new SIPTransferOptions())->setDialtone(SIPDialtone::SIP_DIALTONE_UK);
    $this->client(SIPServiceClient::class)->transferSIPParticipant('my-room', 'caller', 'tel:+15105550100', $options);

    /** @var \Livekit\TransferSIPParticipantRequest $request */
    $request = $this->lastRequest(TransferSIPParticipantRequest::class);
    $this->assertSame(SIPDialtone::SIP_DIALTONE_UK, $request->getDialtone());
  }

  /**
   * Tests that a dispatch carries its thread ID.
   */
  public function testCreateDispatchThreadId(): void {
    $client = $this->client(AgentDispatchServiceClient::class);

    $client->createDispatch('my-agent', 'my-room', threadId: 'AT_123');
    /** @var \Livekit\CreateAgentDispatchRequest $request */
    $request = $this->lastRequest(CreateAgentDispatchRequest::class);
    $this->assertSame('AT_123', $request->getThreadId());

    $client->createDispatch('my-agent', 'my-room');
    $request = $this->lastRequest(CreateAgentDispatchRequest::class);
    $this->assertSame('', $request->getThreadId());
  }

  /**
   * Tests that room creation sends each agent's thread ID, in every form.
   */
  public function testCreateRoomAgentThreadId(): void {
    $this->client(RoomServiceClient::class)->createRoom(new RoomCreateOptions([
      'name' => 'my-room',
      'agents' => [
        new RoomAgentDispatch(['agentName' => 'a', 'threadId' => 'AT_1']),
        ['agent_name' => 'b', 'thread_id' => 'AT_2'],
        new LKRoomAgentDispatch(['agent_name' => 'c', 'thread_id' => 'AT_3']),
      ],
    ]));

    /** @var \Livekit\CreateRoomRequest $request */
    $request = $this->lastRequest(CreateRoomRequest::class);
    $agents = $request->getAgents();
    $this->assertSame('AT_1', $agents[0]->getThreadId());
    $this->assertSame('AT_2', $agents[1]->getThreadId());
    $this->assertSame('AT_3', $agents[2]->getThreadId());
  }

  /**
   * Tests that a token's room configuration keeps a protobuf agent's thread ID.
   */
  public function testRoomConfigurationAgentThreadId(): void {
    $config = new RoomConfiguration([
      'agents' => [new LKRoomAgentDispatch(['agent_name' => 'a', 'thread_id' => 'AT_1'])],
    ]);

    $this->assertSame('AT_1', $config->getData()['agents'][0]['threadId']);
  }

  /**
   * Tests that every start method sends an encoding preset, including 0.
   */
  public function testEgressEncodingPresets(): void {
    $client = $this->client(EgressServiceClient::class);
    $file = new EncodedFileOutput(['filepath' => 'a.mp4']);

    // H264_720P_30 is 0, so it must not be dropped as falsy.
    $client->startRoomCompositeEgress('my-room', 'grid', $file, EncodingOptionsPreset::H264_720P_30);
    /** @var \Livekit\RoomCompositeEgressRequest $request */
    $request = $this->lastRequest(RoomCompositeEgressRequest::class);
    $this->assertSame('preset', $request->getOptions());
    $this->assertSame(EncodingOptionsPreset::H264_720P_30, $request->getPreset());

    $client->startWebEgress('https://example.com', $file, EncodingOptionsPreset::H264_1080P_30);
    /** @var \Livekit\WebEgressRequest $request */
    $request = $this->lastRequest(WebEgressRequest::class);
    $this->assertSame(EncodingOptionsPreset::H264_1080P_30, $request->getPreset());

    $client->startParticipantEgress('my-room', 'alice', $file, EncodingOptionsPreset::H264_720P_60);
    /** @var \Livekit\ParticipantEgressRequest $request */
    $request = $this->lastRequest(ParticipantEgressRequest::class);
    $this->assertSame(EncodingOptionsPreset::H264_720P_60, $request->getPreset());

    $client->startTrackCompositeEgress('my-room', $file, 'TR_audio', 'TR_video', EncodingOptionsPreset::H264_1080P_60);
    /** @var \Livekit\TrackCompositeEgressRequest $request */
    $request = $this->lastRequest(TrackCompositeEgressRequest::class);
    $this->assertSame(EncodingOptionsPreset::H264_1080P_60, $request->getPreset());
  }

  /**
   * Tests that custom encoding options and no options are still sent as such.
   */
  public function testEgressAdvancedEncodingAndDefault(): void {
    $client = $this->client(EgressServiceClient::class);
    $file = new EncodedFileOutput(['filepath' => 'a.mp4']);

    $client->startRoomCompositeEgress('my-room', 'grid', $file, new EncodingOptions(['width' => 640, 'height' => 360]));
    /** @var \Livekit\RoomCompositeEgressRequest $request */
    $request = $this->lastRequest(RoomCompositeEgressRequest::class);
    $this->assertSame('advanced', $request->getOptions());
    $this->assertSame(640, $request->getAdvanced()->getWidth());

    $client->startRoomCompositeEgress('my-room', 'grid', $file);
    $request = $this->lastRequest(RoomCompositeEgressRequest::class);
    $this->assertSame('', $request->getOptions());
  }

  /**
   * Tests that file outputs without a path or prefix are sent as file outputs.
   */
  public function testEgressFileOutputsWithoutPath(): void {
    $client = $this->client(EgressServiceClient::class);

    $client->startRoomCompositeEgress('my-room', 'grid', new EncodedFileOutput(['file_type' => EncodedFileType::MP4]));
    /** @var \Livekit\RoomCompositeEgressRequest $request */
    $request = $this->lastRequest(RoomCompositeEgressRequest::class);
    $this->assertCount(1, $request->getFileOutputs());
    $this->assertSame('', $request->getFileOutputs()[0]->getFilepath());

    $client->startRoomCompositeEgress('my-room', 'grid', new SegmentedFileOutput(['playlist_name' => 'index.m3u8']));
    $request = $this->lastRequest(RoomCompositeEgressRequest::class);
    $this->assertCount(1, $request->getSegmentOutputs());
    $this->assertSame('index.m3u8', $request->getSegmentOutputs()[0]->getPlaylistName());
  }

  /**
   * Tests that participant egress sends file and segment outputs.
   *
   * ParticipantEgressRequest has no deprecated single-output fields, so
   * sending one failed for every file or segmented output.
   */
  public function testParticipantEgressFileOutputs(): void {
    $client = $this->client(EgressServiceClient::class);

    $client->startParticipantEgress('my-room', 'alice', new EncodedFileOutput(['filepath' => 'alice.mp4']));
    /** @var \Livekit\ParticipantEgressRequest $request */
    $request = $this->lastRequest(ParticipantEgressRequest::class);
    $this->assertCount(1, $request->getFileOutputs());
    $this->assertSame('alice.mp4', $request->getFileOutputs()[0]->getFilepath());

    $client->startParticipantEgress('my-room', 'alice', new SegmentedFileOutput(['filename_prefix' => 'alice']));
    $request = $this->lastRequest(ParticipantEgressRequest::class);
    $this->assertCount(1, $request->getSegmentOutputs());
    $this->assertSame('alice', $request->getSegmentOutputs()[0]->getFilenamePrefix());
  }

  /**
   * Tests that every SIP participant option reaches its request field.
   */
  public function testCreateSIPParticipantAllOptions(): void {
    $options = (new SIPParticipantOptions())
      ->setFromNumber('+15105550199')
      ->setParticipantIdentity('caller')
      ->setParticipantName('Caller')
      ->setDisplayName('ACME')
      ->setParticipantMetadata('{"a":1}')
      ->setParticipantAttributes(['0' => 'zero'])
      ->setDtmf('1234#')
      ->setDialtone(SIPDialtone::SIP_DIALTONE_AUTO)
      ->setHidePhoneNumber(TRUE)
      ->setHeaders(['X-Custom' => 'yes'])
      ->setIncludeHeaders(SIPHeaderOptions::SIP_ALL_HEADERS)
      ->setRingingTimeout(30)
      ->setMaxCallDuration(600)
      ->setKrispEnabled(TRUE)
      ->setMediaEncryption(SIPMediaEncryption::SIP_MEDIA_ENCRYPT_ALLOW)
      ->setMedia(new SIPMediaConfig())
      ->setWaitUntilAnswered(TRUE)
      ->setSipRequestUri(new SIPRequestDest())
      ->setSipToHeader(new SIPNamedDest())
      ->setSipFromHeader(new SIPNamedDest())
      ->setToUserOverride('user')
      ->setDestination(new Destination())
      ->setSipSourceCallId('SCL_1');
    $this->client(SIPServiceClient::class)->createSIPParticipant('ST_1', '+15105550100', 'my-room', $options);

    /** @var \Livekit\CreateSIPParticipantRequest $request */
    $request = $this->lastRequest(CreateSIPParticipantRequest::class);
    $this->assertSame('+15105550199', $request->getSipNumber());
    $this->assertSame('caller', $request->getParticipantIdentity());
    $this->assertSame('ACME', $request->getDisplayName());
    $this->assertSame('zero', $request->getParticipantAttributes()['0']);
    $this->assertSame('yes', $request->getHeaders()['X-Custom']);
    $this->assertSame(30, (int) $request->getRingingTimeout()->getSeconds());
    $this->assertSame(600, (int) $request->getMaxCallDuration()->getSeconds());
    $this->assertSame('user', $request->getToUserOverride());
    $this->assertSame('SCL_1', $request->getSipSourceCallId());
    $this->assertTrue($request->getWaitUntilAnswered());
  }

  /**
   * Tests that SIP updates send a partial update or a full replacement.
   */
  public function testSIPPartialUpdates(): void {
    $client = $this->client(SIPServiceClient::class);

    $client->updateSIPInboundTrunk('ST_1', new SIPInboundTrunkUpdate(['name' => 'renamed']));
    /** @var \Livekit\UpdateSIPInboundTrunkRequest $request */
    $request = $this->lastRequest(UpdateSIPInboundTrunkRequest::class);
    $this->assertSame('update', $request->getAction());
    $this->assertSame('renamed', $request->getUpdate()->getName());

    $client->updateSIPInboundTrunk('ST_1', new SIPInboundTrunkInfo(['name' => 'replaced']));
    $request = $this->lastRequest(UpdateSIPInboundTrunkRequest::class);
    $this->assertSame('replace', $request->getAction());

    $client->updateSIPOutboundTrunk('ST_2', new SIPOutboundTrunkUpdate(['metadata' => 'm']));
    /** @var \Livekit\UpdateSIPOutboundTrunkRequest $request */
    $request = $this->lastRequest(UpdateSIPOutboundTrunkRequest::class);
    $this->assertSame('m', $request->getUpdate()->getMetadata());

    $client->updateSIPDispatchRule('SDR_1', new SIPDispatchRuleUpdate(['name' => 'rule']));
    /** @var \Livekit\UpdateSIPDispatchRuleRequest $request */
    $request = $this->lastRequest(UpdateSIPDispatchRuleRequest::class);
    $this->assertSame('rule', $request->getUpdate()->getName());
  }

  /**
   * Tests that WhatsApp calls are signed with the grants they need, no more.
   */
  public function testWhatsAppCallGrants(): void {
    $client = $this->client(ConnectorServiceClient::class);

    $client->connectWhatsAppCall('call-1', new SessionDescription(['type' => 'answer', 'sdp' => 'v=0']));
    $this->assertArrayNotHasKey('video', $this->lastAuthClaims());

    $client->disconnectWhatsAppCall('call-1', 0);
    $this->assertArrayNotHasKey('video', $this->lastAuthClaims());

    $client->dialWhatsAppCall('pn-1', '+15551112222', 'key', 'v1', new WhatsAppCallOptions(['room_name' => 'my-room']));
    $claims = $this->lastAuthClaims();
    $this->assertTrue($claims['video']['roomCreate']);
    $this->assertSame('my-room', $claims['video']['room']);
  }

  /**
   * Tests that connector calls send their options and agents in every form.
   */
  public function testConnectorCallOptions(): void {
    $client = $this->client(ConnectorServiceClient::class);

    $client->connectTwilioCall(TwilioCallDirection::TWILIO_CALL_DIRECTION_INBOUND, new TwilioCallOptions([
      'room_name' => 'my-room',
      'agents' => [['agent_name' => 'a', 'restart_policy' => 'JRP_NEVER']],
      'participant_attributes' => ['0' => 'zero'],
      'destination_country' => 'US',
    ]));
    /** @var \Livekit\ConnectTwilioCallRequest $request */
    $request = $this->lastRequest(ConnectTwilioCallRequest::class);
    $this->assertSame('my-room', $request->getRoomName());
    $this->assertSame(JobRestartPolicy::JRP_NEVER, $request->getAgents()[0]->getRestartPolicy());
    $this->assertSame('zero', $request->getParticipantAttributes()['0']);
    $this->assertSame('US', $request->getDestinationCountry());

    $client->dialWhatsAppCall('PN_1', '+15105550100', 'key', '24.0', new WhatsAppCallOptions([
      'whatsapp_biz_opaque_callback_data' => 'cb',
      'ringing_timeout' => 20,
      'agents' => [new RoomAgentDispatch(['agentName' => 'b'])],
    ]));
    /** @var \Livekit\DialWhatsAppCallRequest $request */
    $request = $this->lastRequest(DialWhatsAppCallRequest::class);
    $this->assertSame('cb', $request->getWhatsappBizOpaqueCallbackData());
    $this->assertSame(20, (int) $request->getRingingTimeout()->getSeconds());
    $this->assertSame('b', $request->getAgents()[0]->getAgentName());
  }

  /**
   * Tests that room creation accepts the room name "0" and restart policy names.
   */
  public function testCreateRoomNameZeroAndRestartPolicyName(): void {
    $this->client(RoomServiceClient::class)->createRoom(new RoomCreateOptions([
      'name' => '0',
      'agents' => [['agent_name' => 'a', 'restart_policy' => 'JRP_NEVER']],
    ]));

    /** @var \Livekit\CreateRoomRequest $request */
    $request = $this->lastRequest(CreateRoomRequest::class);
    $this->assertSame('0', $request->getName());
    $this->assertSame(JobRestartPolicy::JRP_NEVER, $request->getAgents()[0]->getRestartPolicy());
  }

  /**
   * Tests that a track egress to a file without a path is sent as a file.
   */
  public function testTrackEgressDirectFileWithoutPath(): void {
    $client = $this->client(EgressServiceClient::class);

    $client->startTrackEgress('my-room', new DirectFileOutput(), 'TR_1');
    /** @var \Livekit\TrackEgressRequest $request */
    $request = $this->lastRequest(TrackEgressRequest::class);
    $this->assertTrue($request->hasFile());

    $client->startTrackEgress('my-room', 'wss://example.com/track', 'TR_1');
    $request = $this->lastRequest(TrackEgressRequest::class);
    $this->assertSame('wss://example.com/track', $request->getWebsocketUrl());
  }

}
