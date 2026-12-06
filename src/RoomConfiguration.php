<?php

namespace Agence104\LiveKit;

use Agence104\LiveKit\Traits\CaseConverter;
use Agence104\LiveKit\Traits\JsonMessageDecoder;
use Livekit\ProxyConfig;
use Livekit\RoomEgress;

/**
 * Defines the room configuration for the access token.
 */
class RoomConfiguration {
  use CaseConverter;
  use JsonMessageDecoder;

  /**
   * Used as ID, must be unique.
   */
  protected ?string $name = NULL;

  /**
   * Number of seconds to keep the room open if no one joins.
   */
  protected ?int $emptyTimeout = NULL;

  /**
   * Number of seconds to keep the room open after everyone leaves.
   */
  protected ?int $departureTimeout = NULL;

  /**
   * Limit number of participants that can be in a room, excluding Egress and Ingress participants.
   */
  protected ?int $maxParticipants = NULL;

  /**
   * Metadata of the room.
   */
  protected ?string $metadata = NULL;

  /**
   * Egress to start automatically when the room is created.
   */
  protected ?RoomEgress $egress = NULL;

  /**
   * Playout delay of subscriber.
   */
  protected ?int $minPlayoutDelay = NULL;

  /**
   * Maximum playout delay.
   */
  protected ?int $maxPlayoutDelay = NULL;

  /**
   * Improves A/V sync when playout_delay set to a value larger than 200ms.
   * It will disable transceiver re-use so not recommended for rooms with frequent subscription changes.
   */
  protected ?bool $syncStreams = NULL;

  /**
   * Define agents that should be dispatched to this room.
   *
   * @var \Agence104\LiveKit\RoomAgentDispatch[]|null
   */
  protected ?array $agents = NULL;

  /**
   * Tags of the room.
   *
   * @var array<string, string>|null
   */
  protected ?array $tags = NULL;

  /**
   * RoomConfiguration class constructor.
   *
   * @param array $properties
   *   A list of properties with values to assign upon initializing the class.
   *
   * @throws \Exception
   *   When an agent dispatch is not an accepted form, or an egress given in
   *   protojson form cannot be decoded (it needs the bcmath or protobuf PHP
   *   extension).
   */
  public function __construct(array $properties = []) {
    $this->assignProperties($properties);
  }

  /**
   * {@inheritdoc}
   */
  protected function convertPropertyValue(string $property, mixed $value): mixed {
    if ($property === 'agents' && is_array($value)) {
      return array_map([RoomAgentDispatch::class, 'from'], $value);
    }
    // A decoded roomConfig claim carries the egress in protojson form;
    // rebuild the message so getEgress() always returns a RoomEgress.
    if ($property === 'egress' && (is_array($value) || $value instanceof \stdClass)) {
      $egress = new RoomEgress();
      if ($value !== []) {
        $this->mergeJsonMessage($egress, json_encode($value), TRUE, 'a room configuration egress');
      }
      return $egress;
    }
    return $value;
  }

  /**
   * Get the room name.
   *
   * @return string|null
   *   The room name.
   */
  public function getName(): ?string {
    return $this->name;
  }

  /**
   * Set the room name.
   *
   * @param string|null $name
   *   The room name.
   *
   * @return $this
   */
  public function setName(?string $name): self {
    $this->name = $name;
    return $this;
  }

  /**
   * Get the empty timeout.
   *
   * @return int|null
   *   The empty timeout in seconds.
   */
  public function getEmptyTimeout(): ?int {
    return $this->emptyTimeout;
  }

  /**
   * Set the empty timeout.
   *
   * @param int|null $emptyTimeout
   *   The empty timeout in seconds.
   *
   * @return $this
   */
  public function setEmptyTimeout(?int $emptyTimeout): self {
    $this->emptyTimeout = $emptyTimeout;
    return $this;
  }

  /**
   * Get the departure timeout.
   *
   * @return int|null
   *   The departure timeout in seconds.
   */
  public function getDepartureTimeout(): ?int {
    return $this->departureTimeout;
  }

  /**
   * Set the departure timeout.
   *
   * @param int|null $departureTimeout
   *   The departure timeout in seconds.
   *
   * @return $this
   */
  public function setDepartureTimeout(?int $departureTimeout): self {
    $this->departureTimeout = $departureTimeout;
    return $this;
  }

  /**
   * Get the maximum participants.
   *
   * @return int|null
   *   The maximum participants.
   */
  public function getMaxParticipants(): ?int {
    return $this->maxParticipants;
  }

  /**
   * Set the maximum participants.
   *
   * @param int|null $maxParticipants
   *   The maximum participants.
   *
   * @return $this
   */
  public function setMaxParticipants(?int $maxParticipants): self {
    $this->maxParticipants = $maxParticipants;
    return $this;
  }

  /**
   * Get the room metadata.
   *
   * @return string|null
   *   The room metadata.
   */
  public function getMetadata(): ?string {
    return $this->metadata;
  }

  /**
   * Set the room metadata.
   *
   * @param string|null $metadata
   *   The room metadata.
   *
   * @return $this
   */
  public function setMetadata(?string $metadata): self {
    $this->metadata = $metadata;
    return $this;
  }

  /**
   * Get the egress configuration.
   *
   * @return \Livekit\RoomEgress|null
   *   The egress to start when the room is created.
   */
  public function getEgress(): ?RoomEgress {
    return $this->egress;
  }

  /**
   * Set the egress configuration.
   *
   * @param \Livekit\RoomEgress|null $egress
   *   The egress to start when the room is created.
   *
   * @return $this
   */
  public function setEgress(?RoomEgress $egress): self {
    $this->egress = $egress;
    return $this;
  }

  /**
   * Check that the egress configuration carries no sensitive credentials.
   *
   * Access tokens are signed, not encrypted, so anyone holding one can read
   * its room configuration. This rejects storage secrets (S3 and AliOSS
   * secrets, GCP credentials, Azure account keys) in any egress output, and
   * any room composite stream output, whose URLs carry stream keys. It does
   * not validate the credentials themselves.
   *
   * @throws \Exception
   *   When the egress configuration contains sensitive credentials.
   */
  public function checkCredentials(): void {
    if ($this->egress === NULL) {
      return;
    }

    // Stream URLs carry stream keys.
    $hasStream = FALSE;
    $outputs = [];
    if ($this->egress->hasRoom()) {
      $room = $this->egress->getRoom();
      $hasStream = $room->hasStream() || count($room->getStreamOutputs()) > 0;
      $outputs[] = $room->getFile();
      $outputs[] = $room->getSegments();
      array_push(
        $outputs,
        ...iterator_to_array($room->getFileOutputs()),
        ...iterator_to_array($room->getSegmentOutputs()),
        ...iterator_to_array($room->getImageOutputs())
      );
    }
    if ($this->egress->hasParticipant()) {
      $participant = $this->egress->getParticipant();
      array_push(
        $outputs,
        ...iterator_to_array($participant->getFileOutputs()),
        ...iterator_to_array($participant->getSegmentOutputs())
      );
    }
    if ($this->egress->hasTracks()) {
      $outputs[] = $this->egress->getTracks();
    }

    $hasSecret = FALSE;
    foreach ($outputs as $output) {
      if ($output !== NULL && $this->outputHasCredentials($output)) {
        $hasSecret = TRUE;
        break;
      }
    }

    if ($hasStream || $hasSecret) {
      throw new \Exception('Room configuration should not contain sensitive credentials.');
    }
  }

  /**
   * Check whether an egress output's storage upload carries a secret.
   *
   * @param \Livekit\EncodedFileOutput|\Livekit\SegmentedFileOutput|\Livekit\ImageOutput|\Livekit\AutoTrackEgress $output
   *   The egress output.
   *
   * @return bool
   *   TRUE when the output holds a storage secret.
   */
  private function outputHasCredentials(object $output): bool {
    if ($output->hasS3()) {
      $s3 = $output->getS3();
      if ($s3->getSecret() !== ''
        || $s3->getSessionToken() !== ''
        || $s3->getAssumeRoleExternalId() !== ''
        || $this->proxyHasPassword($s3->getProxy())) {
        return TRUE;
      }
    }
    if ($output->hasGcp()) {
      $gcp = $output->getGcp();
      if ($gcp->getCredentials() !== '' || $this->proxyHasPassword($gcp->getProxy())) {
        return TRUE;
      }
    }
    return ($output->hasAzure() && $output->getAzure()->getAccountKey() !== '')
      || ($output->hasAliOSS() && $output->getAliOSS()->getSecret() !== '');
  }

  /**
   * Check whether a storage proxy carries a password.
   *
   * @param \Livekit\ProxyConfig|null $proxy
   *   The proxy configuration.
   *
   * @return bool
   *   TRUE when the password field is set, or the URL embeds one, as in
   *   http://user:password@proxy.
   */
  private function proxyHasPassword(?ProxyConfig $proxy): bool {
    if ($proxy === NULL) {
      return FALSE;
    }
    return $proxy->getPassword() !== ''
      || preg_match('#^(?:[a-z][a-z0-9+.-]*://)?[^/?\#@]*:[^/?\#@]*@#i', $proxy->getUrl()) === 1;
  }

  /**
   * Get the room tags.
   *
   * @return array<string, string>|null
   *   The room tags.
   */
  public function getTags(): ?array {
    return $this->tags;
  }

  /**
   * Set the room tags.
   *
   * @param array<string, string>|null $tags
   *   The room tags. Keys are kept as given.
   *
   * @return $this
   */
  public function setTags(?array $tags): self {
    $this->tags = $tags;
    return $this;
  }

  /**
   * Get the minimum playout delay.
   *
   * @return int|null
   *   The minimum playout delay.
   */
  public function getMinPlayoutDelay(): ?int {
    return $this->minPlayoutDelay;
  }

  /**
   * Set the minimum playout delay.
   *
   * @param int|null $minPlayoutDelay
   *   The minimum playout delay.
   *
   * @return $this
   */
  public function setMinPlayoutDelay(?int $minPlayoutDelay): self {
    $this->minPlayoutDelay = $minPlayoutDelay;
    return $this;
  }

  /**
   * Get the maximum playout delay.
   *
   * @return int|null
   *   The maximum playout delay.
   */
  public function getMaxPlayoutDelay(): ?int {
    return $this->maxPlayoutDelay;
  }

  /**
   * Set the maximum playout delay.
   *
   * @param int|null $maxPlayoutDelay
   *   The maximum playout delay.
   *
   * @return $this
   */
  public function setMaxPlayoutDelay(?int $maxPlayoutDelay): self {
    $this->maxPlayoutDelay = $maxPlayoutDelay;
    return $this;
  }

  /**
   * Check if sync streams is enabled.
   *
   * @return bool|null
   *   The sync streams setting.
   */
  public function isSyncStreams(): ?bool {
    return $this->syncStreams;
  }

  /**
   * Set the sync streams setting.
   *
   * @param bool|null $syncStreams
   *   The sync streams setting.
   *
   * @return $this
   */
  public function setSyncStreams(?bool $syncStreams): self {
    $this->syncStreams = $syncStreams;
    return $this;
  }

  /**
   * Get the agents that should be dispatched to this room.
   *
   * @return \Agence104\LiveKit\RoomAgentDispatch[]|null
   *   The agents array.
   */
  public function getAgents(): ?array {
    return $this->agents;
  }

  /**
   * Set the agents that should be dispatched to this room.
   *
   * @param \Agence104\LiveKit\RoomAgentDispatch[]|null $agents
   *   The agents array. Entries may take any form accepted by
   *   RoomAgentDispatch::from().
   *
   * @return $this
   */
  public function setAgents(?array $agents): self {
    if ($agents !== NULL) {
      $agents = array_map([RoomAgentDispatch::class, 'from'], $agents);
    }
    $this->agents = $agents;
    return $this;
  }

  /**
   * Return the object properties which have been defined as an array.
   *
   * @return array
   *   The object properties.
   */
  public function getData(): array {
    $data = [];
    $vars = get_object_vars($this);

    foreach ($vars as $key => $value) {
      if ($value !== NULL) {
        if ($key === 'agents' && is_array($value)) {
          $data[$key] = [];
          foreach ($value as $agent) {
            $data[$key][] = $agent->getData();
          }
        }
        elseif ($key === 'egress') {
          // Emit the protojson form as objects, so empty nested messages
          // encode as {} rather than [] in the claim; an empty egress is
          // the same as none.
          $json = $value->serializeToJsonString();
          if ($json !== '{}') {
            $data[$key] = json_decode($json);
          }
        }
        elseif ($key === 'tags') {
          // An empty map is the same as none, and would encode as a list.
          if ($value !== []) {
            $data[$key] = $value;
          }
        }
        else {
          $data[$key] = $value;
        }
      }
    }

    return $data;
  }

}
