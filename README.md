# LiveKit Server API for PHP

Use this SDK to interact with [livekit](https://github.com/livekit/livekit-server) server APIs and create access tokens from your PHP Backend.

It covers:

- Access tokens (`AccessToken`) with video, SIP, agent, inference and observability grants, and webhook verification (`WebhookReceiver`).
- Rooms, egress and ingress (`RoomServiceClient`, `EgressServiceClient`, `IngressServiceClient`).
- SIP trunks, dispatch rules and calls (`SIPServiceClient`), and agent dispatch (`AgentDispatchServiceClient`).
- LiveKit Cloud APIs: phone numbers, cloud agents, agent simulations and WhatsApp/Twilio connectors (`PhoneNumberServiceClient`, `AgentServiceClient`, `AgentSimulationServiceClient`, `ConnectorServiceClient`).

## Installation

### Requirements

- php: >= 8.1
- ext-bcmath, or the protobuf extension, to receive webhooks and to decode tokens whose room configuration carries an egress

### Composer

```
composer require agence104/livekit-server-sdk
```

## Usage

### Environment Variables

You may store credentials in environment variables. If host, api-key or api-secret is not passed in when creating a service client, an AccessToken or a WebhookReceiver, the values in the following env vars will be used:

- LIVEKIT_URL
- LIVEKIT_API_KEY
- LIVEKIT_API_SECRET

`LIVEKIT_URL` may be the `https://` or the `wss://` URL of your project; the service clients send their requests over HTTPS either way.

### HTTP Client

The service clients find an installed PSR-18 HTTP client, Guzzle by default. To set timeouts or a proxy, pass your own client as the fourth constructor argument:

```php
use Agence104\LiveKit\RoomServiceClient;
use GuzzleHttp\Client;

$svc = new RoomServiceClient($host, 'api-key', 'secret-key', new Client(['timeout' => 10]));
```

### Creating Access Tokens

Creating a token for participant to join a room.

```php

use Agence104\LiveKit\AccessToken;
use Agence104\LiveKit\AccessTokenOptions;
use Agence104\LiveKit\VideoGrant;

// If this room doesn't exist, it'll be automatically created when the first
// client joins.
$roomName = 'name-of-room';
// The identifier to be used for participant.
$participantName = 'user-name';

// Define the token options.
$tokenOptions = (new AccessTokenOptions())
  ->setIdentity($participantName)
  ->setName('Display Name')
  ->setMetadata('{"role":"host"}')
  ->setAttributes(['team' => 'sales']);

// Define the video grants.
$videoGrant = (new VideoGrant())
  ->setRoomJoin()
  ->setRoomName($roomName);

// Initialize and fetch the JWT Token.
$token = (new AccessToken('api-key', 'secret-key'))
  ->init($tokenOptions)
  ->setGrant($videoGrant)
  ->toJwt();

```

By default, the token expires after 6 hours. You may override this by passing `ttl`, expressed in seconds, in the access token options.

Tokens are signed with HS256, which needs an API secret of at least 32 bytes; LiveKit's generated secrets are longer. The `'secret-key'` placeholder in these examples stands for your real secret.

### Parsing the Access Tokens

Converting the JWT Token into a ClaimGrants.

```php
use Agence104\LiveKit\AccessToken;

// Initialize and parse the JWT Token.
$claimGrants = (new AccessToken('api-key', 'secret-key'))
  ->fromJwt($token);

// Grants and claims are available through getters; each grant getter
// returns NULL when the token does not carry that grant.
$videoGrant = $claimGrants->getVideoGrant();
$sipGrant = $claimGrants->getSipGrant();
$agentGrant = $claimGrants->getAgentGrant();
$roomConfig = $claimGrants->getRoomConfig();
```

### Permissions in Access Tokens

It's possible to customize the permissions of each participant:

```php
use Agence104\LiveKit\AccessToken;
use Agence104\LiveKit\VideoGrant;

$videoGrant = (new VideoGrant())
  ->setRoomJoin() // TRUE by default.
  ->setRoomName('name-of-room')
  ->setCanPublish(FALSE)
  ->setCanSubscribe(); // TRUE by default.

$token = (new AccessToken('api-key', 'secret-key'))
  ->init($tokenOptions)
  ->setGrant($videoGrant)
  ->toJwt();
```

This will allow the participant to subscribe to tracks, but not publish their own to the room.

Tokens for server-side integrations carry other grants, alone or combined with a video grant:

```php
use Agence104\LiveKit\AccessToken;
use Agence104\LiveKit\AgentGrant;
use Agence104\LiveKit\InferenceGrant;
use Agence104\LiveKit\ObservabilityGrant;
use Agence104\LiveKit\SIPGrant;

$token = (new AccessToken('api-key', 'secret-key'))
  // Manage SIP trunks and dispatch rules, and place SIP calls.
  ->setSipGrant((new SIPGrant())->setAdmin()->setCall())
  // Manage cloud agents, simulations and the agent dispatch queue
  // (LiveKit Cloud).
  ->setAgentGrant(
    (new AgentGrant())
      ->setAdmin()
      ->setSimulationAdmin()
      ->setDispatchAdmin()
  )
  // Use LiveKit Inference.
  ->setInferenceGrant((new InferenceGrant())->setPerform())
  // Publish observability data.
  ->setObservabilityGrant((new ObservabilityGrant())->setWrite())
  ->toJwt();
```

### Room Configuration in Access Tokens

A token can carry the configuration of the room the participant creates on join, including agents to dispatch, and a room preset (LiveKit Cloud). `setKind()` on the options sets the participant kind (`standard`, `ingress`, `egress`, `sip` or `agent`).

```php
use Agence104\LiveKit\AccessTokenOptions;
use Agence104\LiveKit\RoomAgentDispatch;
use Agence104\LiveKit\RoomConfiguration;
use Livekit\JobRestartPolicy;

$roomConfig = (new RoomConfiguration())
  ->setEmptyTimeout(300)
  ->setMaxParticipants(20)
  ->setMetadata('{"topic":"support"}')
  ->setTags(['team' => 'support'])
  ->setAgents([
    (new RoomAgentDispatch())
      ->setAgentName('my-agent')
      ->setMetadata('{"language":"fr"}')
      ->setRestartPolicy(JobRestartPolicy::JRP_NEVER)
      ->setAttributes(['tier' => 'premium']),
  ]);

$tokenOptions = (new AccessTokenOptions())
  ->setIdentity('user-name')
  ->setRoomConfig($roomConfig)
  ->setRoomPreset('my-preset');
```

`setEgress()` on the configuration takes a `\Livekit\RoomEgress` message to start recording or streaming automatically when the room is created.

Tokens are signed, not encrypted, so anyone holding one can read its room configuration. `toJwt()` therefore refuses to sign a token whose egress carries storage secrets (S3 secrets, session tokens and role external IDs, AliOSS secrets, GCP credentials, Azure account keys, proxy passwords) or a room stream output, whose URLs hold stream keys. Configure those credentials on the egress service instead. For a token that never leaves your servers, call `setAllowSensitiveCredentials()` on the `AccessToken` to sign it anyway.

### Managing Rooms

`RoomServiceClient` gives you APIs to manage rooms and their participants. It also requires a pair of api key/secret key to operate.

```php
use Agence104\LiveKit\RoomAgentDispatch;
use Agence104\LiveKit\RoomCreateOptions;
use Agence104\LiveKit\RoomServiceClient;
use Livekit\JobRestartPolicy;

$host = 'https://my.livekit.host';
$svc = new RoomServiceClient($host, 'api-key', 'secret-key');

// List rooms.
$rooms = $svc->listRooms();

// Create a new room.
$opts = (new RoomCreateOptions())
  ->setName('myroom')
  ->setEmptyTimeout(10)
  ->setMaxParticipants(20)
  ->setTags(['team' => 'support'])
  // Dispatch an agent when the room is created. The restart policy and the
  // deployment are LiveKit Cloud features.
  ->setAgents([
    (new RoomAgentDispatch())
      ->setAgentName('my-agent')
      ->setRestartPolicy(JobRestartPolicy::JRP_NEVER)
      ->setDeployment('prod')
      ->setAttributes(['locale' => 'fr']),
  ]);
$room = $svc->createRoom($opts);

// Call a method a participant registered through a client SDK.
$response = $svc->performRpc('myroom', 'participant-identity', 'greet', '{"name":"Ada"}');
$result = $response->getPayload();

// Remove a participant. Tokens issued before the Unix timestamp given as
// third argument (by default, now plus one minute) are rejected afterwards;
// a token issued later still lets the participant rejoin.
$svc->removeParticipant('myroom', 'participant-identity');

// Delete a room.
$svc->deleteRoom('myroom');
```

### Managing Egress

`EgressServiceClient` gives you APIs to record and stream rooms, participants and tracks.

```php
use Agence104\LiveKit\EgressServiceClient;
use Livekit\EncodedFileOutput;
use Livekit\EncodingOptionsPreset;
use Livekit\FileOutput;
use Livekit\Output;
use Livekit\SegmentedFileOutput;
use Livekit\SegmentedFileProtocol;
use Livekit\StartEgressRequest;
use Livekit\StreamDestination;
use Livekit\StreamOutput;
use Livekit\WebSource;

$host = 'https://my.livekit.host';
$svc = new EgressServiceClient($host, 'api-key', 'secret-key');

// Record a room composite to a file in 1080p. Pass an EncodingOptionsPreset
// value, or an EncodingOptions message for custom settings. The file path is
// optional; without one, the server names the file.
$egress = $svc->startRoomCompositeEgress(
  'myroom',
  'grid',
  new EncodedFileOutput(['filepath' => 'recordings/{room_name}.mp4']),
  EncodingOptionsPreset::H264_1080P_30
);

// Record HLS with fragmented MP4 segments (HLS_PROTOCOL gives MPEG-TS).
// EncodedFileType::MCAP is also available, for one channel per captured track.
$hls = $svc->startRoomCompositeEgress(
  'myroom',
  'grid',
  new SegmentedFileOutput([
    'protocol' => SegmentedFileProtocol::HLS_FMP4_PROTOCOL,
    'filename_prefix' => 'hls/{room_name}',
    'playlist_name' => 'index.m3u8',
  ])
);

// Or describe the egress in one request: a template, web page or media-track
// source, an encoding, outputs, storage and webhooks.
$egress = $svc->startEgress(new StartEgressRequest([
  'web' => new WebSource(['url' => 'https://example.com/live']),
  'preset' => EncodingOptionsPreset::H264_720P_30,
  'outputs' => [
    new Output(['file' => new FileOutput(['filepath' => 'recordings/live.mp4'])]),
  ],
]));

// Stream to RTMP destinations, each with an ID of your choice. The ID comes
// back on the matching stream info, so you can tell the streams apart.
$stream = $svc->startRoomCompositeEgress('myroom', 'grid', new StreamOutput([
  'destinations' => [
    new StreamDestination(['id' => 'youtube', 'url' => 'rtmp://a.rtmp.youtube.com/live2/stream-key']),
  ],
]));

// Add a destination to the running stream, or remove a URL from it.
$svc->updateStream(
  $stream->getEgressId(),
  addDestinations: [['id' => 'twitch', 'url' => 'rtmp://live.twitch.tv/app/stream-key']]
);

// List egress; pass the previous response's next page token to page through.
$list = $svc->listEgress('myroom');
$next = $list->getNextPageToken();
if ($next !== NULL && $next->getToken() !== '') {
  $more = $svc->listEgress('myroom', pageToken: $next->getToken());
}

// Stop an egress.
$svc->stopEgress($egress->getEgressId());
```

### Managing Ingress

`IngressServiceClient` gives you APIs to ingest RTMP, WHIP or URL streams into a room.

```php
use Agence104\LiveKit\IngressServiceClient;
use Livekit\IngressInput;

$host = 'https://my.livekit.host';
$svc = new IngressServiceClient($host, 'api-key', 'secret-key');

// Create an RTMP ingress; the response carries the stream URL and key.
$ingress = $svc->createIngress(
  IngressInput::RTMP_INPUT,
  'my-ingress',
  'myroom',
  'ingress-publisher',
  'Ingress Publisher'
);

// Or pull a URL (HLS, RTMP or a media file) into the room.
$ingress = $svc->createIngress(
  IngressInput::URL_INPUT,
  'my-url-ingress',
  'myroom',
  'url-publisher',
  'URL Publisher',
  url: 'https://example.com/stream.m3u8'
);

// Update an ingress; only the values given are changed. Disabling it
// rejects new connections.
$svc->updateIngress($ingress->getIngressId(), 'renamed-ingress');
$svc->updateIngress($ingress->getIngressId(), enabled: FALSE);

// List ingress; pass the previous response's next page token to page through.
$list = $svc->listIngress('myroom');
$next = $list->getNextPageToken();
if ($next !== NULL && $next->getToken() !== '') {
  $more = $svc->listIngress('myroom', pageToken: $next->getToken());
}

// Delete an ingress.
$svc->deleteIngress($ingress->getIngressId());
```

### Managing SIP

`SIPServiceClient` gives you APIs to manage SIP trunks, dispatch rules, and participants.

```php
use Agence104\LiveKit\SIPParticipantOptions;
use Agence104\LiveKit\SIPServiceClient;
use Agence104\LiveKit\SIPTransferOptions;
use Livekit\SIPInboundTrunkInfo;
use Livekit\SIPOutboundTrunkInfo;
use Livekit\SIPDispatchRule;
use Livekit\SIPDispatchRuleDirect;
use Livekit\SIPDialtone;
use Livekit\SIPDispatchRuleInfo;
use Livekit\SIPInboundTrunkUpdate;
use Livekit\TwirpError;

$host = 'https://my.livekit.host';
$svc = new SIPServiceClient($host, 'api-key', 'secret-key');

// Create a SIP inbound trunk.
$inboundTrunk = $svc->createSIPInboundTrunk(new SIPInboundTrunkInfo([
  'name' => 'My Inbound Trunk',
  'numbers' => ['+15551234567'],
  'allowed_numbers' => ['+15559876543'],
]));

// Create a SIP outbound trunk.
$outboundTrunk = $svc->createSIPOutboundTrunk(new SIPOutboundTrunkInfo([
  'name' => 'My Outbound Trunk',
  'address' => 'sip.provider.com',
  'numbers' => ['+15551234567'],
]));

// List inbound trunks. Pass a page size and the last ID seen to page through
// large lists; the dispatch rule and outbound trunk lists work the same way.
$inboundTrunks = $svc->listSIPInboundTrunk(limit: 50);
$nextPage = $svc->listSIPInboundTrunk(afterId: 'ST_last-id-seen', limit: 50);

// Rename an inbound trunk, leaving its other settings untouched. Passing a
// SIPInboundTrunkInfo instead replaces the whole trunk; outbound trunks and
// dispatch rules work the same way.
$svc->updateSIPInboundTrunk($inboundTrunk->getSipTrunkId(), new SIPInboundTrunkUpdate([
  'name' => 'Renamed Inbound Trunk',
]));

// Create a dispatch rule to route calls to a room.
$dispatchRule = $svc->createSIPDispatchRule(new SIPDispatchRuleInfo([
  'name' => 'My Dispatch Rule',
  'rule' => new SIPDispatchRule([
    'dispatch_rule_direct' => new SIPDispatchRuleDirect([
      'room_name' => 'my-sip-room',
    ]),
  ]),
]));

// Make an outbound SIP call and connect it to a room.
$opts = (new SIPParticipantOptions())
  ->setParticipantIdentity('sip-caller')
  ->setParticipantName('Phone User')
  // Play the dial tone of the called number's country while the call rings.
  ->setDialtone(SIPDialtone::SIP_DIALTONE_AUTO)
  // Optional: send a different user in the To header than the number dialed.
  // Use this rather than a "To" entry in setHeaders(), which would produce a
  // malformed INVITE.
  ->setToUserOverride('1000');

$participant = $svc->createSIPParticipant(
  $outboundTrunk->getSipTrunkId(),
  '+15559876543',
  'my-sip-room',
  $opts
);

// Transfer a SIP participant to a tel: or sip: URI. The response reports the
// transfer ID, status and reason. A failed transfer throws a TwirpError whose
// meta carries the reason (a \Livekit\SIPTransferReason name) and, when the
// far end answered with an error, the SIP status.
try {
  $transfer = $svc->transferSIPParticipant(
    'my-sip-room',
    'sip-caller',
    'tel:+15551112222',
    (new SIPTransferOptions())->setDialtone(SIPDialtone::SIP_DIALTONE_AUTO)
  );
}
catch (TwirpError $e) {
  $reason = $e->getMeta('sip_transfer_reason');
  $sipStatusCode = $e->getMeta('sip_status_code');
}

// Forward a live inbound call to another number (LiveKit Cloud). The new call
// keeps the original caller's number as its caller ID.
$forwarded = $svc->createSIPParticipant(
  $outboundTrunk->getSipTrunkId(),
  '+15553334444',
  'my-sip-room',
  (new SIPParticipantOptions())->setSipSourceCallId('SCL_inbound-call-id')
);

// Delete a trunk.
$svc->deleteSIPTrunk($inboundTrunk->getSipTrunkId());

// Delete a dispatch rule.
$svc->deleteSIPDispatchRule($dispatchRule->getSipDispatchRuleId());
```

### Managing Phone Numbers

`PhoneNumberServiceClient` gives you APIs to search, purchase, and manage phone numbers (requires LiveKit Cloud).

```php
use Agence104\LiveKit\PhoneNumberServiceClient;

$host = 'https://my.livekit.host';
$svc = new PhoneNumberServiceClient($host, 'api-key', 'secret-key');

// Search available phone numbers.
$results = $svc->searchPhoneNumbers('US', '415');

// Purchase phone numbers.
$purchased = $svc->purchasePhoneNumber(['+14155551234']);

// List phone numbers.
$phoneNumbers = $svc->listPhoneNumbers();

// Get a phone number by ID.
$phoneNumber = $svc->getPhoneNumber('pn_123');

// Assign a dispatch rule to a phone number, or rename it. Values left out are
// unchanged; an empty dispatch rule ID removes the association.
$svc->updatePhoneNumber('sdr_dispatch-rule-id', 'pn_123');
$svc->updatePhoneNumber(id: 'pn_123', name: 'Front desk');

// Release phone numbers.
$svc->releasePhoneNumbers(['pn_123']);
```

### Agent Dispatch

`AgentDispatchServiceClient` gives you APIs to dispatch agents to rooms.

```php
use Agence104\LiveKit\AgentDispatchServiceClient;

$host = 'https://my.livekit.host';
$svc = new AgentDispatchServiceClient($host, 'api-key', 'secret-key');

// Create an agent dispatch, optionally with metadata and attributes for the
// agent. A restart policy and a deployment can also be given (LiveKit Cloud).
$dispatch = $svc->createDispatch('my-agent', 'my-room', '{"language":"fr"}', attributes: ['tier' => 'premium']);

// Attach the job to an agent thread (an AT_ ID), so the call reads and writes
// a conversation that outlives the session.
$threaded = $svc->createDispatch('my-agent', 'my-room', threadId: 'AT_thread-id');

// Get a specific dispatch; NULL when it does not exist.
$found = $svc->getDispatch($dispatch->getId(), 'my-room');

// List all dispatches for a room.
$dispatches = $svc->listDispatch('my-room');

// Delete a dispatch.
$svc->deleteDispatch($dispatch->getId(), 'my-room');
```

### Connector (WhatsApp / Twilio)

`ConnectorServiceClient` gives you APIs to connect WhatsApp and Twilio calls to LiveKit rooms.

```php
use Agence104\LiveKit\ConnectorServiceClient;
use Agence104\LiveKit\RoomAgentDispatch;
use Agence104\LiveKit\TwilioCallOptions;
use Agence104\LiveKit\WhatsAppCallOptions;
use Livekit\ConnectTwilioCallRequest\TwilioCallDirection;
use Livekit\DisconnectWhatsAppCallRequest\DisconnectReason;
use Livekit\SessionDescription;

$host = 'https://my.livekit.host';
$svc = new ConnectorServiceClient($host, 'api-key', 'secret-key');

// Dial an outbound WhatsApp call.
$opts = (new WhatsAppCallOptions())
  ->setRoomName('my-room')
  ->setParticipantIdentity('whatsapp-user')
  ->setAgents([new RoomAgentDispatch(['agentName' => 'my-agent'])]);

$response = $svc->dialWhatsAppCall(
  'your-business-phone-id',
  '+15559876543',
  'your-api-key',
  '24.0',
  $opts
);

// Accept an inbound WhatsApp call.
$opts = (new WhatsAppCallOptions())
  ->setRoomName('my-room');

$response = $svc->acceptWhatsAppCall(
  'your-business-phone-id',
  'your-api-key',
  '24.0',
  'call-id-from-meta',
  new SessionDescription(['type' => 'offer', 'sdp' => '...']),
  $opts
);

// Disconnect a WhatsApp call.
$svc->disconnectWhatsAppCall('call-id', DisconnectReason::BUSINESS_INITIATED, 'your-api-key');

// Connect a Twilio call to a room.
$opts = (new TwilioCallOptions())
  ->setRoomName('my-room')
  ->setParticipantIdentity('twilio-caller');

$response = $svc->connectTwilioCall(
  TwilioCallDirection::TWILIO_CALL_DIRECTION_INBOUND,
  $opts
);
```

### Agent Simulation

`AgentSimulationServiceClient` gives you APIs to create and manage agent simulation runs and scenarios (requires LiveKit Cloud). Simulations are served by the LiveKit Cloud API, so a project URL such as `https://my-project.livekit.cloud`, or no host at all, sends requests to `https://cloud-api.livekit.io`; any other host is used as given.

```php
use Agence104\LiveKit\AgentSimulationServiceClient;
use Agence104\LiveKit\SimulationRunOptions;
use Agence104\LiveKit\SimulationScenario;
use Livekit\SimulationMode;
use Livekit\SimulationRun\CI;
use Livekit\SimulationRun\SamplingOptions;

$host = 'https://my-project.livekit.cloud';
$svc = new AgentSimulationServiceClient($host, 'api-key', 'secret-key');

// Create a simulation run that generates scenarios from the agent source.
$opts = (new SimulationRunOptions())
  ->setProjectId('proj-123')
  ->setAgentName('my-agent')
  ->setNumSimulations(5)
  ->setRegion('us-east-1');
$run = $svc->createSimulationRun($opts);

// Run in audio mode, with impairments applied to the simulated caller's audio.
$opts = (new SimulationRunOptions())
  ->setProjectId('proj-123')
  ->setAgentName('my-agent')
  ->setNumSimulations(5)
  ->setMode(SimulationMode::SIMULATION_MODE_AUDIO)
  ->setBackgroundNoise(TRUE)
  ->setPacketLoss(TRUE);
$run = $svc->createSimulationRun($opts);

// Test the agent over a real phone call: every job dials the number over SIP
// instead of dispatching the agent. Without a trunk, the call is placed from
// sipNumber, which must be a LiveKit phone number the project owns.
$opts = (new SimulationRunOptions())
  ->setProjectId('proj-123')
  ->setAgentName('my-agent')
  ->setNumSimulations(5)
  ->setMode(SimulationMode::SIMULATION_MODE_AUDIO)
  ->setSipCallTo('+15551234567')
  ->setSipNumber('+15559876543');
$run = $svc->createSimulationRun($opts);

// Target a named deployment of the agent instead of production.
$opts = (new SimulationRunOptions())
  ->setProjectId('proj-123')
  ->setAgentName('my-agent')
  ->setNumSimulations(5)
  ->setDeployment('staging');
$run = $svc->createSimulationRun($opts);

// Or run inline scenarios as a scenario group (mirrors a scenarios.yaml file).
// The optional SCNG_ and SCN_ IDs from the file keep runs of the same
// scenarios comparable over time.
$opts = (new SimulationRunOptions())
  ->setProjectId('proj-123')
  ->setAgentName('my-agent')
  ->setScenarioGroupName('smoke-tests')
  ->setScenarioGroupId('SCNG_smoke-tests-id')
  ->setScenarios([
    (new SimulationScenario())
      ->setId('SCN_greeting-id')
      ->setLabel('Greeting test')
      ->setInstructions('Greet the agent')
      ->setAgentExpectations('Agent responds with a greeting'),
  ]);
$run = $svc->createSimulationRun($opts);

// Run each inline scenario three times; a scenario passes when two thirds of
// its samples pass. The CI details link the run back to the pipeline job.
$opts->setSampling(new SamplingOptions(['samples' => 3, 'pass_rate' => 0.67]))
  ->setCi(new CI([
    'provider' => 'github_actions',
    'commit_sha' => 'abc123',
    'run_url' => 'https://github.com/acme/agent/actions/runs/1',
  ]));
$run = $svc->createSimulationRun($opts);

// Upload the agent source using the presigned POST request from the create
// response, then confirm the upload to start the run.
$svc->confirmSimulationSourceUpload('proj-123', $run->getSimulationRunId(), 'agent.py');

// Get a simulation run.
$details = $svc->getSimulationRun('proj-123', $run->getSimulationRunId());

// List simulation runs, optionally filtered by status, creation window, agent
// name and mode. Times accept Unix seconds, DateTime objects or Timestamps.
$runs = $svc->listSimulationRuns('proj-123');
$recent = $svc->listSimulationRuns(
  'proj-123',
  startTime: new \DateTimeImmutable('-7 days'),
  endTime: new \DateTimeImmutable(),
  agentName: 'my-agent',
  mode: SimulationMode::SIMULATION_MODE_AUDIO
);

// Count runs per time bucket over a window; both bounds are required. The
// response lists the non-empty buckets and the bucket width the server chose.
$counts = $svc->countSimulationRuns('proj-123', strtotime('-7 days'), time());

// Cancel a simulation run.
$svc->cancelSimulationRun('proj-123', $run->getSimulationRunId());

// Create a scenario from a past agent session. The scenario is returned
// inline (scenarios are not stored server-side); add it to a scenarios.yaml
// file or pass it to a future run.
$scenario = $svc->createScenarioFromSession('proj-123', 'room-id')->getScenario();
$svc->createSimulationRun(
  (new SimulationRunOptions())
    ->setProjectId('proj-123')
    ->setAgentName('my-agent')
    ->setScenarios([$scenario])
);
```

### Cloud Agent Management

`AgentServiceClient` gives you APIs to manage cloud-hosted agents, their deployments, secrets, and private links (requires LiveKit Cloud).

Pass your project URL as usual: the client sends its requests to the agents host of the same domain (`https://my-project.livekit.cloud` becomes `https://agents.livekit.cloud`), as the Go server SDK does. Set the `LK_AGENTS_URL` environment variable to use another agents host.

```php
use Agence104\LiveKit\AgentServiceClient;

$host = 'https://my.livekit.host';
$svc = new AgentServiceClient($host, 'api-key', 'secret-key');

// List agents.
$agents = $svc->listAgents();

// Restart an agent.
$svc->restartAgent('agent-id');

// Rollback an agent to a previous version.
$svc->rollbackAgent('agent-id', 'v1.0.0');

// Create a private link.
$link = $svc->createPrivateLink('my-link', 'us-east-1', 443, 'vpce-xxx');

// List private links.
$links = $svc->listPrivateLinks();

// Delete an agent.
$svc->deleteAgent('agent-id');
```

### Receiving Webhooks

`WebhookReceiver` verifies the signature of the events LiveKit posts to your webhook URL and decodes them into `\Livekit\WebhookEvent` objects. Decoding needs the bcmath PHP extension (or the protobuf extension), because every event carries 64-bit integers that the protobuf runtime parses with it.

```php
use Agence104\LiveKit\WebhookReceiver;

$receiver = new WebhookReceiver('api-key', 'secret-key');

// $body is the raw request body and $authHeader the Authorization header.
$event = $receiver->receive($body, $authHeader);

switch ($event->getEvent()) {
  case 'room_finished':
    // Why the room ended, see \Livekit\RoomEndReason.
    $reason = $event->getRoomEndReason();
    break;

  case 'participant_joined':
  case 'participant_left':
    $participant = $event->getParticipant();
    break;

  case 'egress_ended':
    $egress = $event->getEgressInfo();
    break;

  case 'agent_job_started':
  case 'agent_job_ended':
    $job = $event->getJob();
    break;
}
```

Events: `room_started`, `room_finished`, `participant_joined`, `participant_left`,
`participant_connection_aborted`, `track_published`, `track_unpublished`,
`egress_started`, `egress_updated`, `egress_ended`, `ingress_started`,
`ingress_ended`, `agent_job_started`, `agent_job_ended`.

### Running Tests

We'll utilize Lando to streamline the test execution process. However, should you choose to run the tests on your local
environment directly, you can certainly proceed with that approach.

#### Step 1:

Generate your environment file by duplicating `example.env` and renaming the copy to `.env`, then enter your credentials
accordingly.

#### Step 2:

Start the lando project.

```
lando start
```

#### Step 3:

Run the tests. This single command handles everything automatically: creating a test room, starting load test participants, running PHPUnit, and cleaning up when done.

```
lando test
```

#### Running without Lando

Export `LIVEKIT_URL`, `LIVEKIT_API_KEY` and `LIVEKIT_API_SECRET` (for example from `.env`) and run PHPUnit directly. The tests that talk to a server expect a room named by `LIVEKIT_TEST_ROOM` (default `testRoomParticipants`) with participants in it, and the egress streaming tests stream to two RTMP ingresses they create and delete themselves. Set `LIVEKIT_EGRESS_RTMP_URL` and `LIVEKIT_EGRESS_RTMP_URL2` to use your own RTMP targets instead.

```
vendor/bin/phpunit --testdox --configuration phpunit.xml
```

The token, grant, option and request-construction tests run without a server. Tests for LiveKit Cloud-only APIs (phone numbers) are skipped unless `LIVEKIT_CLOUD_TESTS` is set, since a self-hosted server does not serve those endpoints.

<!--BEGIN_REPO_NAV-->
<br/><table>
<thead><tr><th colspan="2">LiveKit Ecosystem</th></tr></thead>
<tbody>
<tr><td>Agents SDKs</td><td><a href="https://github.com/livekit/agents">Python</a> · <a href="https://github.com/livekit/agents-js">Node.js</a></td></tr><tr></tr>
<tr><td>LiveKit SDKs</td><td><a href="https://github.com/livekit/client-sdk-js">Browser</a> · <a href="https://github.com/livekit/client-sdk-swift">Swift</a> · <a href="https://github.com/livekit/client-sdk-android">Android</a> · <a href="https://github.com/livekit/client-sdk-flutter">Flutter</a> · <a href="https://github.com/livekit/client-sdk-react-native">React Native</a> · <a href="https://github.com/livekit/rust-sdks">Rust</a> · <a href="https://github.com/livekit/node-sdks">Node.js</a> · <a href="https://github.com/livekit/python-sdks">Python</a> · <a href="https://github.com/livekit/client-sdk-unity">Unity</a> · <a href="https://github.com/livekit/client-sdk-unity-web">Unity (WebGL)</a> · <a href="https://github.com/livekit/client-sdk-esp32">ESP32</a> · <a href="https://github.com/livekit/client-sdk-cpp">C++</a></td></tr><tr></tr>
<tr><td>Robotics</td><td><a href="https://github.com/livekit/portal">Portal</a> · <a href="https://github.com/livekit/ros-portal">Portal for ROS</a></td></tr><tr></tr>
<tr><td>Starter Apps</td><td><a href="https://github.com/livekit-examples/agent-starter-python">Python Agent</a> · <a href="https://github.com/livekit-examples/agent-starter-node">TypeScript Agent</a> · <a href="https://github.com/livekit-examples/agent-starter-react">React App</a> · <a href="https://github.com/livekit-examples/agent-starter-swift">SwiftUI App</a> · <a href="https://github.com/livekit-examples/agent-starter-android">Android App</a> · <a href="https://github.com/livekit-examples/agent-starter-flutter">Flutter App</a> · <a href="https://github.com/livekit-examples/agent-starter-react-native">React Native App</a> · <a href="https://github.com/livekit-examples/agent-starter-embed">Web Embed</a></td></tr><tr></tr>
<tr><td>UI Components</td><td><a href="https://github.com/livekit/components-js">React</a> · <a href="https://github.com/livekit/components-android">Android Compose</a> · <a href="https://github.com/livekit/components-swift">SwiftUI</a> · <a href="https://github.com/livekit/components-flutter">Flutter</a></td></tr><tr></tr>
<tr><td>Server APIs</td><td><a href="https://github.com/livekit/node-sdks">Node.js</a> · <a href="https://github.com/livekit/server-sdk-go">Golang</a> · <a href="https://github.com/livekit/server-sdk-ruby">Ruby</a> · <a href="https://github.com/livekit/server-sdk-kotlin">Java/Kotlin</a> · <a href="https://github.com/livekit/python-sdks">Python</a> · <a href="https://github.com/livekit/rust-sdks">Rust</a> · <b>PHP (community)</b> · <a href="https://github.com/pabloFuente/livekit-server-sdk-dotnet">.NET (community)</a></td></tr><tr></tr>
<tr><td>Resources</td><td><a href="https://docs.livekit.io">Docs</a> · <a href="https://docs.livekit.io/mcp">Docs MCP Server</a> · <a href="https://github.com/livekit/livekit-cli">CLI</a> · <a href="https://cloud.livekit.io">LiveKit Cloud</a></td></tr><tr></tr>
<tr><td>LiveKit Server OSS</td><td><a href="https://github.com/livekit/livekit">LiveKit server</a> · <a href="https://github.com/livekit/egress">Egress</a> · <a href="https://github.com/livekit/ingress">Ingress</a> · <a href="https://github.com/livekit/sip">SIP</a></td></tr><tr></tr>
<tr><td>Community</td><td><a href="https://community.livekit.io">Developer Community</a> · <a href="https://livekit.io/join-slack">Slack</a> · <a href="https://x.com/livekit">X</a> · <a href="https://www.youtube.com/@livekit_io">YouTube</a></td></tr>
</tbody>
</table>
<!--END_REPO_NAV-->
