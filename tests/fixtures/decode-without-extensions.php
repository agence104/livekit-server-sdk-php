<?php

/**
 * @file
 * Runs a decoding scenario for the tests that need neither bcmath nor protobuf.
 *
 * The tests start this script with `php -n`, which loads no php.ini and so no
 * shared extensions, then check the JSON it prints: which decoder extensions
 * were loaded and the exception the scenario threw, if any.
 *
 * Usage: php -n decode-without-extensions.php <scenario>
 */

use Agence104\LiveKit\AccessToken;
use Agence104\LiveKit\AccessTokenOptions;
use Agence104\LiveKit\RoomConfiguration;
use Agence104\LiveKit\VideoGrant;
use Agence104\LiveKit\WebhookReceiver;
use Firebase\JWT\JWT;
use Livekit\EncodedFileOutput;
use Livekit\EncodingOptions;
use Livekit\RoomCompositeEgressRequest;
use Livekit\RoomEgress;

require __DIR__ . '/../../vendor/autoload.php';

const API_KEY = 'decode-test-key';
const API_SECRET = 'decode-test-secret-decode-test-secret';

/**
 * Signs a webhook body the way the LiveKit server does.
 */
function sign_webhook(string $body): string {
  $now = time();
  return JWT::encode([
    'iss' => API_KEY,
    'iat' => $now,
    'nbf' => $now,
    'exp' => $now + 300,
    'sha256' => base64_encode(hash('sha256', $body, TRUE)),
  ], API_SECRET, 'HS256');
}

$scenarios = [
  // A webhook event with an integer field.
  'webhook' => function (): void {
    $body = json_encode(['event' => 'room_started', 'createdAt' => '1700000000']);
    (new WebhookReceiver(API_KEY, API_SECRET))->receive($body, sign_webhook($body));
  },
  // A webhook event whose JSON does not match the message.
  'webhook-malformed' => function (): void {
    $body = '{"participant":{"state":[]}}';
    (new WebhookReceiver(API_KEY, API_SECRET))->receive($body, sign_webhook($body));
  },
  // A token whose room configuration carries an egress with integer fields.
  'token-egress' => function (): void {
    $egress = new RoomEgress([
      'room' => new RoomCompositeEgressRequest([
        'advanced' => new EncodingOptions(['width' => 1280]),
        'file_outputs' => [new EncodedFileOutput(['filepath' => 'a.mp4'])],
      ]),
    ]);
    $options = (new AccessTokenOptions())
      ->setIdentity('me')
      ->setRoomConfig((new RoomConfiguration())->setEgress($egress));
    $jwt = (new AccessToken(API_KEY, API_SECRET, $options))
      ->setGrant((new VideoGrant())->setRoomJoin()->setRoomName('myroom'))
      ->toJwt();
    (new AccessToken(API_KEY, API_SECRET))->fromJwt($jwt);
  },
];

$scenario = $argv[1] ?? '';
if (!isset($scenarios[$scenario])) {
  fwrite(STDERR, "Unknown scenario: $scenario\n");
  exit(2);
}

$result = [
  'bcmath' => extension_loaded('bcmath'),
  'protobuf' => extension_loaded('protobuf'),
  'error' => NULL,
  'message' => NULL,
];
try {
  $scenarios[$scenario]();
}
catch (\Throwable $e) {
  $result['error'] = get_class($e);
  $result['message'] = $e->getMessage();
}
echo json_encode($result);
