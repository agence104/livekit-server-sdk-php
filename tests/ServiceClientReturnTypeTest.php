<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\AgentDispatchServiceClient;
use Agence104\LiveKit\AgentServiceClient;
use Agence104\LiveKit\AgentSimulationServiceClient;
use Agence104\LiveKit\ConnectorServiceClient;
use Agence104\LiveKit\EgressServiceClient;
use Agence104\LiveKit\IngressServiceClient;
use Agence104\LiveKit\PhoneNumberServiceClient;
use Agence104\LiveKit\RoomServiceClient;
use Agence104\LiveKit\SIPServiceClient;
use PHPUnit\Framework\TestCase;

/**
 * Checks that every wrapper method returns what its generated RPC returns.
 *
 * A protocol upgrade can change an RPC's response type; in v1.51.0,
 * TransferSIPParticipant went from Empty to TransferSIPParticipantResponse.
 * A wrapper still declaring the old type then fails with a TypeError at
 * runtime, which only a live call would catch. This test runs without a
 * server: it pairs each public wrapper method with the generated client
 * method of the same name and compares their declared return types.
 */
class ServiceClientReturnTypeTest extends TestCase {

  /**
   * Provides every service client class.
   *
   * @return array<string, array{class-string}>
   *   The client classes keyed by short name.
   */
  public static function clientProvider(): array {
    return [
      'AgentDispatchServiceClient' => [AgentDispatchServiceClient::class],
      'AgentServiceClient' => [AgentServiceClient::class],
      'AgentSimulationServiceClient' => [AgentSimulationServiceClient::class],
      'ConnectorServiceClient' => [ConnectorServiceClient::class],
      'EgressServiceClient' => [EgressServiceClient::class],
      'IngressServiceClient' => [IngressServiceClient::class],
      'PhoneNumberServiceClient' => [PhoneNumberServiceClient::class],
      'RoomServiceClient' => [RoomServiceClient::class],
      'SIPServiceClient' => [SIPServiceClient::class],
    ];
  }

  /**
   * Tests that wrapper return types match the generated client's.
   *
   * @param class-string $class
   *   The wrapper class.
   *
   * @dataProvider clientProvider
   */
  public function testReturnTypesMatchGeneratedClient(string $class): void {
    $wrapper = new \ReflectionClass($class);
    $generated = new \ReflectionClass(
      $wrapper->getProperty('rpc')->getType()->getName()
    );

    $compared = 0;
    foreach ($wrapper->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
      if ($method->isConstructor()) {
        continue;
      }
      // Wrappers are named after their RPC in lowerCamelCase; helpers that
      // do not map to an RPC (getDispatch(), getOutputParams()) are skipped.
      $rpc = ucfirst($method->getName());
      if (!$generated->hasMethod($rpc)) {
        continue;
      }

      $expected = (string) $generated->getMethod($rpc)->getReturnType();
      $actual = (string) $method->getReturnType();
      $this->assertSame(
        $expected,
        $actual,
        "$class::{$method->getName()}() declares '$actual' but the generated {$generated->getShortName()}::$rpc() returns '$expected'."
      );
      $compared++;
    }

    $this->assertGreaterThan(0, $compared, "$class has no method paired with a generated RPC.");
  }

}
