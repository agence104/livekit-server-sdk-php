<?php

namespace Agence104\LiveKit;

use Agence104\LiveKit\Traits\CaseConverter;
use Agence104\LiveKit\Traits\DurationConverter;
use Google\Protobuf\Duration;
use Livekit\Destination;
use Livekit\SIPMediaConfig;
use Livekit\SIPNamedDest;
use Livekit\SIPRequestDest;

/**
 * Defines the options for creating a SIP participant.
 */
class SIPParticipantOptions {
  use CaseConverter;
  use DurationConverter;

  /**
   * Optional SIP From number to use. If empty, trunk number is used.
   */
  protected ?string $fromNumber = NULL;

  /**
   * Optional identity of the participant in LiveKit room.
   */
  protected ?string $participantIdentity = NULL;

  /**
   * Optional name of the participant in LiveKit room.
   */
  protected ?string $participantName = NULL;

  /**
   * Optional display name for the 'From' SIP header.
   */
  protected ?string $displayName = NULL;

  /**
   * Optional user-defined metadata attached to the participant.
   */
  protected ?string $participantMetadata = NULL;

  /**
   * Optional user-defined attributes attached to the participant.
   */
  protected ?array $participantAttributes = NULL;

  /**
   * Optionally send following DTMF digits (extension codes) when making a call.
   * Character 'w' can be used to add a 0.5 sec delay.
   */
  protected ?string $dtmf = NULL;

  /**
   * If true, plays a dial tone in the room until the phone is picked up.
   *
   * @deprecated Use $dialtone instead.
   */
  protected ?bool $playDialtone = NULL;

  /**
   * The dial tone to play, as a \Livekit\SIPDialtone value.
   *
   * Overrides playDialtone. SIP_DIALTONE_DISABLED is the protobuf default and
   * counts as unset, so with playDialtone TRUE the ETSI tone still plays.
   *
   * @see \Livekit\SIPDialtone for values.
   */
  protected ?int $dialtone = NULL;

  /**
   * If true, a random value for identity will be used and numbers will be
   * omitted from attributes.
   */
  protected ?bool $hidePhoneNumber = NULL;

  /**
   * Headers sent as-is to help identify this call for the other SIP endpoint.
   */
  protected ?array $headers = NULL;

  /**
   * Map SIP response headers from INVITE to sip.h.* participant attributes.
   *
   * @see \Livekit\SIPHeaderOptions for values.
   */
  protected ?int $includeHeaders = NULL;

  /**
   * Max time for the callee to answer the call.
   */
  protected ?Duration $ringingTimeout = NULL;

  /**
   * Max call duration.
   */
  protected ?Duration $maxCallDuration = NULL;

  /**
   * Enable voice isolation for the callee.
   */
  protected ?bool $krispEnabled = NULL;

  /**
   * Media encryption setting.
   *
   * @deprecated Use $media instead.
   *
   * @see \Livekit\SIPMediaEncryption for values.
   */
  protected ?int $mediaEncryption = NULL;

  /**
   * Media configuration, including encryption and codec settings.
   */
  protected ?SIPMediaConfig $media = NULL;

  /**
   * If true, wait for the call to be answered before returning.
   */
  protected ?bool $waitUntilAnswered = NULL;

  /**
   * Custom SIP request URI (INVITE <uri>).
   */
  protected ?SIPRequestDest $sipRequestUri = NULL;

  /**
   * Custom SIP To header (To: "Name" <uri>).
   */
  protected ?SIPNamedDest $sipToHeader = NULL;

  /**
   * Custom SIP From header (From: "Name" <uri>).
   */
  protected ?SIPNamedDest $sipFromHeader = NULL;

  /**
   * Replaces the user part of the To header, leaving its host, port and
   * transport unchanged. The request URI is not affected, so the call is
   * still placed to the dialed number. Use this instead of adding a "To"
   * entry to the headers map, which would produce a malformed INVITE.
   */
  protected ?string $toUserOverride = NULL;

  /**
   * The destination for the call.
   */
  protected ?Destination $destination = NULL;

  /**
   * The LiveKit SIP call ID (SCL_...) of a live inbound call to forward.
   *
   * LiveKit Cloud only. The call must be in the same project. This is the
   * sip_call_id LiveKit assigns (see \Livekit\SIPParticipantInfo), not the
   * provider's SIP Call-ID header. The new call keeps the original caller's
   * number as its caller ID; if sipFromHeader is set, its user must match it.
   */
  protected ?string $sipSourceCallId = NULL;

  /**
   * SIPParticipantOptions class constructor.
   *
   * @param array $properties
   *   A list of properties with values to assign upon initializing the class.
   */
  public function __construct(array $properties = []) {
    $this->assignProperties($properties);
  }

  /**
   * {@inheritdoc}
   */
  protected function convertPropertyValue(string $property, mixed $value): mixed {
    // Duration fields accept plain seconds.
    if ($property === 'ringingTimeout' || $property === 'maxCallDuration') {
      return $this->toDuration($value);
    }
    return $value;
  }

  /**
   * Get the from number.
   *
   * @return string|null
   *   The from number.
   */
  public function getFromNumber(): ?string {
    return $this->fromNumber;
  }

  /**
   * Set the from number.
   *
   * @param string|null $fromNumber
   *   The SIP From number.
   *
   * @return $this
   */
  public function setFromNumber(?string $fromNumber): self {
    $this->fromNumber = $fromNumber;
    return $this;
  }

  /**
   * Get the participant identity.
   *
   * @return string|null
   *   The participant identity.
   */
  public function getParticipantIdentity(): ?string {
    return $this->participantIdentity;
  }

  /**
   * Set the participant identity.
   *
   * @param string|null $participantIdentity
   *   The participant identity.
   *
   * @return $this
   */
  public function setParticipantIdentity(?string $participantIdentity): self {
    $this->participantIdentity = $participantIdentity;
    return $this;
  }

  /**
   * Get the participant name.
   *
   * @return string|null
   *   The participant name.
   */
  public function getParticipantName(): ?string {
    return $this->participantName;
  }

  /**
   * Set the participant name.
   *
   * @param string|null $participantName
   *   The participant name.
   *
   * @return $this
   */
  public function setParticipantName(?string $participantName): self {
    $this->participantName = $participantName;
    return $this;
  }

  /**
   * Get the display name.
   *
   * @return string|null
   *   The display name.
   */
  public function getDisplayName(): ?string {
    return $this->displayName;
  }

  /**
   * Set the display name.
   *
   * @param string|null $displayName
   *   The display name for the 'From' SIP header.
   *
   * @return $this
   */
  public function setDisplayName(?string $displayName): self {
    $this->displayName = $displayName;
    return $this;
  }

  /**
   * Get the participant metadata.
   *
   * @return string|null
   *   The participant metadata.
   */
  public function getParticipantMetadata(): ?string {
    return $this->participantMetadata;
  }

  /**
   * Set the participant metadata.
   *
   * @param string|null $participantMetadata
   *   The participant metadata.
   *
   * @return $this
   */
  public function setParticipantMetadata(?string $participantMetadata): self {
    $this->participantMetadata = $participantMetadata;
    return $this;
  }

  /**
   * Get the participant attributes.
   *
   * @return array|null
   *   The participant attributes.
   */
  public function getParticipantAttributes(): ?array {
    return $this->participantAttributes;
  }

  /**
   * Set the participant attributes.
   *
   * @param array|null $participantAttributes
   *   The participant attributes.
   *
   * @return $this
   */
  public function setParticipantAttributes(?array $participantAttributes): self {
    $this->participantAttributes = $participantAttributes;
    return $this;
  }

  /**
   * Get the DTMF digits.
   *
   * @return string|null
   *   The DTMF digits.
   */
  public function getDtmf(): ?string {
    return $this->dtmf;
  }

  /**
   * Set the DTMF digits.
   *
   * @param string|null $dtmf
   *   The DTMF digits to send.
   *
   * @return $this
   */
  public function setDtmf(?string $dtmf): self {
    $this->dtmf = $dtmf;
    return $this;
  }

  /**
   * Get the play dialtone flag.
   *
   * @deprecated Use getDialtone() instead.
   *
   * @return bool|null
   *   The play dialtone flag.
   */
  public function getPlayDialtone(): ?bool {
    return $this->playDialtone;
  }

  /**
   * Set the play dialtone flag.
   *
   * @deprecated Use setDialtone() instead. TRUE plays the ETSI tone, like
   *   SIPDialtone::SIP_DIALTONE_ETSI, when no dial tone is set.
   *
   * @param bool|null $playDialtone
   *   Whether to play a dial tone.
   *
   * @return $this
   */
  public function setPlayDialtone(?bool $playDialtone): self {
    $this->playDialtone = $playDialtone;
    return $this;
  }

  /**
   * Get the dial tone.
   *
   * @return int|null
   *   The dial tone, as a \Livekit\SIPDialtone value.
   */
  public function getDialtone(): ?int {
    return $this->dialtone;
  }

  /**
   * Set the dial tone.
   *
   * @param int|null $dialtone
   *   The dial tone to play, as a \Livekit\SIPDialtone value, e.g.
   *   SIPDialtone::SIP_DIALTONE_AUTO to pick it from the called number's
   *   country.
   *
   * @return $this
   */
  public function setDialtone(?int $dialtone): self {
    $this->dialtone = $dialtone;
    return $this;
  }

  /**
   * Get the hide phone number flag.
   *
   * @return bool|null
   *   The hide phone number flag.
   */
  public function getHidePhoneNumber(): ?bool {
    return $this->hidePhoneNumber;
  }

  /**
   * Set the hide phone number flag.
   *
   * @param bool|null $hidePhoneNumber
   *   Whether to hide the phone number.
   *
   * @return $this
   */
  public function setHidePhoneNumber(?bool $hidePhoneNumber): self {
    $this->hidePhoneNumber = $hidePhoneNumber;
    return $this;
  }

  /**
   * Get the headers.
   *
   * @return array|null
   *   The headers.
   */
  public function getHeaders(): ?array {
    return $this->headers;
  }

  /**
   * Set the headers.
   *
   * @param array|null $headers
   *   The SIP headers.
   *
   * @return $this
   */
  public function setHeaders(?array $headers): self {
    $this->headers = $headers;
    return $this;
  }

  /**
   * Get the include headers option.
   *
   * @return int|null
   *   The include headers option.
   */
  public function getIncludeHeaders(): ?int {
    return $this->includeHeaders;
  }

  /**
   * Set the include headers option.
   *
   * @param int|null $includeHeaders
   *   The include headers option.
   *   @see \Livekit\SIPHeaderOptions for values.
   *
   * @return $this
   */
  public function setIncludeHeaders(?int $includeHeaders): self {
    $this->includeHeaders = $includeHeaders;
    return $this;
  }

  /**
   * Get the ringing timeout.
   *
   * @return \Google\Protobuf\Duration|null
   *   The ringing timeout.
   */
  public function getRingingTimeout(): ?Duration {
    return $this->ringingTimeout;
  }

  /**
   * Set the ringing timeout.
   *
   * @param \Google\Protobuf\Duration|int|null $ringingTimeout
   *   The ringing timeout.
   *
   * @return $this
   */
  public function setRingingTimeout(Duration|int|null $ringingTimeout): self {
    $this->ringingTimeout = $this->toDuration($ringingTimeout);
    return $this;
  }

  /**
   * Get the max call duration.
   *
   * @return \Google\Protobuf\Duration|null
   *   The max call duration.
   */
  public function getMaxCallDuration(): ?Duration {
    return $this->maxCallDuration;
  }

  /**
   * Set the max call duration.
   *
   * @param \Google\Protobuf\Duration|int|null $maxCallDuration
   *   The max call duration.
   *
   * @return $this
   */
  public function setMaxCallDuration(Duration|int|null $maxCallDuration): self {
    $this->maxCallDuration = $this->toDuration($maxCallDuration);
    return $this;
  }

  /**
   * Get the Krisp enabled flag.
   *
   * @return bool|null
   *   The Krisp enabled flag.
   */
  public function getKrispEnabled(): ?bool {
    return $this->krispEnabled;
  }

  /**
   * Set the Krisp enabled flag.
   *
   * @param bool|null $krispEnabled
   *   Whether Krisp noise cancellation is enabled.
   *
   * @return $this
   */
  public function setKrispEnabled(?bool $krispEnabled): self {
    $this->krispEnabled = $krispEnabled;
    return $this;
  }

  /**
   * Get the media encryption setting.
   *
   * @return int|null
   *   The media encryption setting.
   */
  public function getMediaEncryption(): ?int {
    return $this->mediaEncryption;
  }

  /**
   * Set the media encryption setting.
   *
   * @param int|null $mediaEncryption
   *   The media encryption setting.
   *   @see \Livekit\SIPMediaEncryption for values.
   *
   * @return $this
   */
  public function setMediaEncryption(?int $mediaEncryption): self {
    $this->mediaEncryption = $mediaEncryption;
    return $this;
  }

  /**
   * Get the wait until answered flag.
   *
   * @return bool|null
   *   The wait until answered flag.
   */
  public function getWaitUntilAnswered(): ?bool {
    return $this->waitUntilAnswered;
  }

  /**
   * Set the wait until answered flag.
   *
   * @param bool|null $waitUntilAnswered
   *   Whether to wait for the call to be answered.
   *
   * @return $this
   */
  public function setWaitUntilAnswered(?bool $waitUntilAnswered): self {
    $this->waitUntilAnswered = $waitUntilAnswered;
    return $this;
  }

  /**
   * Get the media configuration.
   *
   * @return \Livekit\SIPMediaConfig|null
   *   The media configuration.
   */
  public function getMedia(): ?SIPMediaConfig {
    return $this->media;
  }

  /**
   * Set the media configuration.
   *
   * @param \Livekit\SIPMediaConfig|null $media
   *   The media configuration, including encryption and codec settings.
   *
   * @return $this
   */
  public function setMedia(?SIPMediaConfig $media): self {
    $this->media = $media;
    return $this;
  }

  /**
   * Get the SIP request URI.
   *
   * @return \Livekit\SIPRequestDest|null
   *   The SIP request URI.
   */
  public function getSipRequestUri(): ?SIPRequestDest {
    return $this->sipRequestUri;
  }

  /**
   * Set the SIP request URI.
   *
   * @param \Livekit\SIPRequestDest|null $sipRequestUri
   *   The custom SIP request URI (INVITE <uri>).
   *
   * @return $this
   */
  public function setSipRequestUri(?SIPRequestDest $sipRequestUri): self {
    $this->sipRequestUri = $sipRequestUri;
    return $this;
  }

  /**
   * Get the SIP To header.
   *
   * @return \Livekit\SIPNamedDest|null
   *   The SIP To header.
   */
  public function getSipToHeader(): ?SIPNamedDest {
    return $this->sipToHeader;
  }

  /**
   * Set the SIP To header.
   *
   * @param \Livekit\SIPNamedDest|null $sipToHeader
   *   The custom SIP To header (To: "Name" <uri>).
   *
   * @return $this
   */
  public function setSipToHeader(?SIPNamedDest $sipToHeader): self {
    $this->sipToHeader = $sipToHeader;
    return $this;
  }

  /**
   * Get the SIP From header.
   *
   * @return \Livekit\SIPNamedDest|null
   *   The SIP From header.
   */
  public function getSipFromHeader(): ?SIPNamedDest {
    return $this->sipFromHeader;
  }

  /**
   * Set the SIP From header.
   *
   * @param \Livekit\SIPNamedDest|null $sipFromHeader
   *   The custom SIP From header (From: "Name" <uri>).
   *
   * @return $this
   */
  public function setSipFromHeader(?SIPNamedDest $sipFromHeader): self {
    $this->sipFromHeader = $sipFromHeader;
    return $this;
  }

  /**
   * Get the To header user override.
   *
   * @return string|null
   *   The To header user override.
   */
  public function getToUserOverride(): ?string {
    return $this->toUserOverride;
  }

  /**
   * Set the To header user override.
   *
   * Replaces only the user part of the To header; the call is still placed
   * to the dialed number. Do not add a "To" entry to the headers map
   * instead, as that produces a malformed INVITE.
   *
   * @param string|null $toUserOverride
   *   The user to send in the To header, or NULL for no override.
   *
   * @return $this
   */
  public function setToUserOverride(?string $toUserOverride): self {
    $this->toUserOverride = $toUserOverride;
    return $this;
  }

  /**
   * Get the destination.
   *
   * @return \Livekit\Destination|null
   *   The destination.
   */
  public function getDestination(): ?Destination {
    return $this->destination;
  }

  /**
   * Set the destination.
   *
   * @param \Livekit\Destination|null $destination
   *   The destination for the call.
   *
   * @return $this
   */
  public function setDestination(?Destination $destination): self {
    $this->destination = $destination;
    return $this;
  }

  /**
   * Get the source call ID.
   *
   * @return string|null
   *   The LiveKit SIP call ID of the inbound call to forward.
   */
  public function getSipSourceCallId(): ?string {
    return $this->sipSourceCallId;
  }

  /**
   * Set the source call ID, to forward a live inbound call.
   *
   * @param string|null $sipSourceCallId
   *   The LiveKit SIP call ID (SCL_...) of a live inbound call in the same
   *   project. LiveKit Cloud only.
   *
   * @return $this
   */
  public function setSipSourceCallId(?string $sipSourceCallId): self {
    $this->sipSourceCallId = $sipSourceCallId;
    return $this;
  }

  /**
   * Return the options that are set, keyed by request field name.
   *
   * @return array
   *   The CreateSIPParticipantRequest fields.
   */
  public function getData(): array {
    $data = $this->definedPropertiesToSnake();
    // The caller number is the request's sip_number field.
    if (isset($data['from_number'])) {
      $data['sip_number'] = $data['from_number'];
      unset($data['from_number']);
    }
    return $data;
  }
}
