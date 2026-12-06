# Changelog

## [Unreleased]

### Added

- `SIPServiceClient` — manage SIP trunks, dispatch rules, and participants,
  including outbound calls and transfers.
- `AgentDispatchServiceClient` — dispatch agents to rooms.
- `AgentServiceClient` (LiveKit Cloud) — manage cloud agents, deployments,
  secrets, and private links, including the V2 APIs. Requests go to the
  agents host derived from the project URL; `LK_AGENTS_URL` overrides it.
- `AgentSimulationServiceClient` (LiveKit Cloud) — create, list, count and
  cancel agent simulation runs, and derive scenarios from past sessions.
  Requests go to the LiveKit Cloud API (`https://cloud-api.livekit.io`) when
  given a project URL or no host.
- `ConnectorServiceClient` (LiveKit Cloud) — connect WhatsApp and Twilio
  calls to LiveKit rooms.
- `PhoneNumberServiceClient` (LiveKit Cloud) — search, purchase, list,
  update, and release phone numbers, with pagination support.
- `SIPParticipantOptions` and `SIPTransferOptions` for SIP calls, including
  custom SIP URIs/headers, a To-header user override, and media
  configuration.
- `SimulationRunOptions` and `SimulationScenario` for agent simulations,
  including inline scenario groups, concurrency, simulation mode, and audio
  impairments.
- `TwilioCallOptions` and `WhatsAppCallOptions` for connector calls.
- Duration option fields on `SIPParticipantOptions`, `SIPTransferOptions`,
  and `WhatsAppCallOptions` accept a plain number of seconds as well as a
  `\Google\Protobuf\Duration`, in both the setters and the constructors.
- New grant types: `AgentGrant`, `InferenceGrant`, and `ObservabilityGrant`,
  settable on `AccessToken` and returned by `fromJwt()`.
- `VideoGrant`: new `agent` and `canManageAgentSession` permissions.
- `ClaimGrants`: new `kind`, `kindDetails`, and `roomPreset` claims;
  `kind` and `roomPreset` can be set through `AccessTokenOptions`.
- `AccessToken::toJwt()` supports tokens without a video grant
  (e.g. SIP-only or agent-only service tokens).
- Options classes accept snake_case keys in their constructors while
  preserving user-defined map keys (headers, attributes, tags) untouched.
- Webhook events `agent_job_started` and `agent_job_ended`, carrying the agent
  job; `room_finished` events now include the room end reason
  (protocol v1.51.0).
- `RoomAgentDispatch`: `restartPolicy`, `deployment` and `attributes`, carried
  through room creation, connector calls and the token `roomConfig` claim;
  the constructor also accepts snake_case keys.
- `RoomCreateOptions`: `tags`. `RoomConfiguration`: `metadata`, `egress` and
  `tags`, so a token can fully pre-configure the room it creates.
- Tokens whose room configuration egress carries storage secrets or stream
  URLs are refused at signing, as in the Go SDK; call
  `setAllowSensitiveCredentials()` for tokens that stay server-side.
- `EgressServiceClient`: unified `startEgress()` taking a `StartEgressRequest`,
  and a page token on egress listing.
- `RoomServiceClient`: `performRpc()` to call a method a participant
  registered, and a token revocation time on `removeParticipant()`.
- SIP trunk and dispatch rule listing accept `afterId` and `limit` for paging.
- `AgentGrant`: the `dispatchAdmin` permission, to manage the project's agent
  dispatch queue (protocol v1.52.0).
- Agent simulation runs can repeat each scenario with a pass threshold, carry
  the CI pipeline that started them, and keep scenario and scenario-group IDs;
  listing and counting runs can filter by mode (protocol v1.52.0).
- `PhoneNumberServiceClient` can rename a phone number without changing its
  dispatch rule (protocol v1.52.0).
- `IngressServiceClient`: participant metadata and the `enableTranscoding` and
  `enabled` settings on create and update, and a page token on listing.
- `EgressServiceClient::updateStream()` can add stream destinations, each with
  an ID reported back on its stream info; MCAP file output and HLS fMP4
  segments are available (protocol v1.55.0).
- `SIPParticipantOptions` and `SIPTransferOptions`: `dialtone`, to pick the
  dial tone by region; `SIPParticipantOptions`: `sipSourceCallId`, to forward
  a live inbound call (protocol v1.55.0).
- `AgentDispatchServiceClient::createDispatch()` and `RoomAgentDispatch`:
  `threadId`, to attach the job to an agent thread (protocol v1.55.0).
- `SimulationRunOptions`: `sipCallTo`, `sipTrunkId` and `sipNumber` to run a
  simulation over a phone call, plus `deployment` and `personaModel`
  (protocol v1.55.0).
- Service clients accept a PSR-18 HTTP client as fourth constructor
  argument, e.g. a Guzzle client with timeouts or a proxy.
- SIP trunk and dispatch rule updates accept a partial update message that
  changes only the fields it sets, as well as a full replacement.
- `AccessTokenOptions`: `kindDetails`.

### Changed

- Updated the LiveKit Protocol from v1.43.4 to v1.55.0. The generated API
  changes are additive except for those listed under Breaking.
- Generated protobuf code now includes `livekit_rtc.proto` and
  `agent/livekit_agent_session.proto`.
- `twirp/twirp` 0.15 and `google/protobuf` 5 are now allowed.

### Fixed

- Agent dispatch on room creation now works with arrays and
  `RoomAgentDispatch` objects in the `agents` option; only protobuf messages
  worked before. In agent arrays, restart policies may be given by name
  (e.g. `JRP_NEVER`).
- `AccessToken::fromJwt()` now correctly decodes tokens carrying a
  `roomConfig` claim, including nested agent dispatches and tokens signed by
  the Go or Python SDKs.
- Token values such as `"0"` for the identity, name, metadata or attributes
  are no longer dropped, whether set on the token or through
  `AccessTokenOptions`; an identity of `"0"` no longer fails as missing.
- Token attributes with numeric keys such as `'0'` no longer produce a token
  the server rejects.
- `BaseServiceClient::authHeader()` no longer swallows token-generation
  errors and sends the request without an `Authorization` header; the
  exception now surfaces with its real cause instead of an opaque
  server-side 401.
- Updating an ingress no longer sends `bypass_transcoding = false` when that
  argument is omitted.
- Data messages sent without a topic no longer carry an empty topic.
- An image output passed through `EncodedOutputs` is now sent; it was dropped
  unless a segmented output was set too.
- Egress start methods accept an `EncodingOptionsPreset` value; passing one
  previously failed with a type error.
- Egress file outputs without a file path or prefix, including track egress
  to a file, are now sent; they previously failed as an invalid stream or
  WebSocket output.
- Participant egress given an `EncodedFileOutput` or `SegmentedFileOutput`
  directly now works; it failed with an invalid message property error
  unless the output was wrapped in `EncodedOutputs`.
- Service clients accept a `ws://` or `wss://` URL, such as the WebSocket URL
  shown in the LiveKit Cloud dashboard; requests previously failed with an
  unsupported-scheme error.
- `WebhookReceiver`, and `AccessToken::fromJwt()` for tokens whose room
  configuration carries an egress, need the bcmath or protobuf PHP extension;
  without either they now throw an exception naming them, instead of a fatal
  `bccomp()` error. Install `ext-bcmath`.
- `RoomCreateOptions` accepts the room name `"0"`.
- `VideoGrant::getRoom()` returns `NULL` on a grant without a room, instead
  of throwing an uninitialized-property error.
- The `AccessToken` getters for the video grant, SIP grant and SHA-256 hash,
  and `ClaimGrants::getSha256()`, return `NULL` when the token has no such
  value, instead of throwing a `TypeError`.

### Breaking

In `composer.json`:
- Requires `guzzlehttp/guzzle` ^7.0 and `guzzlehttp/psr7` ^2.0. With Guzzle 6
  or psr7 1 the service clients failed on construction unless another PSR-18
  client and PSR-17 factory were installed; upgrade both packages.

In generated `Livekit\DataTrackExtensionID` class:
- `DTEI_PARTICIPANT_SID` is now `255` instead of `1`, and `1` is now
  `DTEI_E2EE` (protocol v1.55.0). Code that stores these IDs or reads frames
  from older servers must map them by protocol version.

In `AccessToken` class:
- The default TTL is now 6 hours instead of 4, as documented and as in the
  other LiveKit SDKs. Set `ttl` explicitly to keep the shorter lifetime.

In `BaseServiceClient` class:
- The constructor throws `Host is required.` when neither a host argument
  nor `LIVEKIT_URL` is set; it previously returned a client with an empty
  host that failed on its first request. Pass the host or set `LIVEKIT_URL`.
- `authHeader()` (protected) changed from
  `authHeader(VideoGrant $videoGrant, ?SIPGrant $sipGrant = NULL)` to
  `authHeader(?VideoGrant $videoGrant = NULL, ?SIPGrant $sipGrant = NULL,
  ?AgentGrant $agentGrant = NULL)`. Subclasses overriding it with the old
  signature must adopt the new one.

In the service client classes:
- Several methods gained optional parameters: every constructor
  (`$httpClient`), and the room participant removal, ingress create, update
  and list, and egress list and stream update methods. The egress start
  methods and `getOutputParams()` take `EncodingOptions|int|null $options`
  instead of `EncodingOptionsPreset|EncodingOptions|null`. Subclasses
  overriding these methods must adopt the new signatures, or PHP fails at
  class declaration.

In `EgressServiceClient` class:
- `getOutputParams()` always returns `NULL` in its second (stream) slot.
  Outputs without a path, prefix or URLs that used to land there are now
  returned in their own output list; code calling it directly should read
  those lists.

In `RoomConfiguration` class:
- The constructor and `setAgents()` convert plain arrays passed under the
  `agents` property into `RoomAgentDispatch` objects, so `getAgents()`
  always returns `RoomAgentDispatch[]`; read entries through the
  `RoomAgentDispatch` getters instead of array access.

In `RoomCreateOptions` class:
- `getData()` filters only `NULL` values instead of all falsy values, so
  PHP-falsy strings such as `metadata = "0"` are now sent instead of
  silently dropped; code reading `getData()` directly should expect the
  extra keys.
- The constructor converts only top-level snake_case keys to camelCase
  (previously recursive), so nested array keys are never rewritten; convert
  nested keys yourself if you relied on the recursive conversion.
- `getData()` emits `agents` as `\Livekit\RoomAgentDispatch` protobuf
  messages instead of plain arrays; code reading `agents` from `getData()`
  must handle message objects.

In `Traits\CaseConverter` trait:
- The `convertArrayKeysToCamel()` method has been removed; convert top-level
  keys with `snakeToCamel()` instead.

## 1.3.5

- Added Support for `topic` when using `SendData()`
- Added nonce to `SendDataRequest()`
- Updated package requirements
- Added support for Laravel 12
- Updated the `updateParticipant()` method to support updating the participant `name` and `attributes`

### Breaking Changes:

In `RoomCreateOptions` class:
- Method `getSyncStream()` has been updated to `getSyncStreams()`

In `RoomServiceClient` class:
- Parameter `destinationSids` has been updated to `destinationIdentities` in the method `sendData()`
