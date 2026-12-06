<?php

namespace Agence104\LiveKit\Tests;

use Agence104\LiveKit\AgentSimulationServiceClient;
use Agence104\LiveKit\SimulationRunOptions;
use Agence104\LiveKit\SimulationScenario;
use Google\Protobuf\Timestamp;
use Livekit\Scenario;
use Livekit\SimulationMode;
use Livekit\SimulationRun;
use Livekit\TokenPagination;
use PHPUnit\Framework\TestCase;

/**
 * Tests the AgentSimulationServiceClient class.
 */
class AgentSimulationServiceClientTest extends TestCase {

  /**
   * The agent simulation service client instance.
   */
  private AgentSimulationServiceClient $client;

  /**
   * Sets up the test environment.
   */
  protected function setUp(): void {
    try {
      $this->client = new AgentSimulationServiceClient();
    }
    catch (\Exception $e) {
      $this->fail('Failed to set up AgentSimulationServiceClient: ' . $e->getMessage());
    }
  }

  /**
   * Tests that simulation requests go to the LiveKit Cloud API.
   *
   * @param string|null $host
   *   The host given to the client.
   * @param string|false $envUrl
   *   The LIVEKIT_URL value, or FALSE for none.
   * @param string $expected
   *   The URL the generated client sends requests to.
   *
   * @dataProvider simulationHostProvider
   */
  public function testSimulationHost(?string $host, string|false $envUrl, string $expected): void {
    $saved = getenv('LIVEKIT_URL');
    putenv($envUrl === FALSE ? 'LIVEKIT_URL' : 'LIVEKIT_URL=' . $envUrl);
    try {
      $client = new AgentSimulationServiceClient($host, 'key', 'secret');
      $rpc = (new \ReflectionProperty($client, 'rpc'))->getValue($client);
      $this->assertSame($expected, (new \ReflectionProperty($rpc, 'addr'))->getValue($rpc));
    }
    finally {
      putenv($saved === FALSE ? 'LIVEKIT_URL' : 'LIVEKIT_URL=' . $saved);
    }
  }

  /**
   * Provides hosts and the URL simulation requests go to.
   *
   * @return array<string, array>
   *   The host, LIVEKIT_URL value and expected URL, keyed by case.
   */
  public static function simulationHostProvider(): array {
    $api = 'https://cloud-api.livekit.io';
    return [
      'project url' => ['https://my-project.livekit.cloud', FALSE, $api],
      'websocket project url' => ['wss://my-project.livekit.cloud', FALSE, $api],
      'project url from environment' => [NULL, 'wss://my-project.livekit.cloud', $api],
      'no host' => [NULL, FALSE, $api],
      'cloud api unchanged' => [$api, FALSE, $api],
      'other host unchanged' => ['https://sim.example.com', FALSE, 'https://sim.example.com'],
      'localhost unchanged' => ['http://localhost:7880', FALSE, 'http://localhost:7880'],
    ];
  }

  /**
   * Tests that every wrapper RPC exists on the generated Twirp client.
   */
  public function testWrapperTargetsExistOnGeneratedClient(): void {
    foreach ([
      'CreateSimulationRun',
      'ConfirmSimulationSourceUpload',
      'GetSimulationRun',
      'ListSimulationRuns',
      'CountSimulationRuns',
      'CancelSimulationRun',
      'CreateScenarioFromSession',
    ] as $rpc) {
      $this->assertTrue(
        method_exists(\Livekit\AgentSimulationClient::class, $rpc),
        "Generated client is missing the $rpc RPC."
      );
    }
  }

  /**
   * Tests the SimulationRunOptions class.
   */
  public function testSimulationRunOptions(): void {
    $options = (new SimulationRunOptions())
      ->setProjectId('proj-123')
      ->setAgentName('test-agent')
      ->setNumSimulations(5)
      ->setRegion('us-east-1')
      ->setConcurrency(2)
      ->setMode(SimulationMode::SIMULATION_MODE_AUDIO)
      ->setBackgroundNoise(TRUE)
      ->setLowQualityMicrophone(FALSE)
      ->setPacketLoss(TRUE);

    $this->assertEquals('proj-123', $options->getProjectId());
    $this->assertEquals('test-agent', $options->getAgentName());
    $this->assertEquals(5, $options->getNumSimulations());
    $this->assertEquals('us-east-1', $options->getRegion());
    $this->assertEquals(2, $options->getConcurrency());
    $this->assertEquals(SimulationMode::SIMULATION_MODE_AUDIO, $options->getMode());
    $this->assertTrue($options->getBackgroundNoise());
    $this->assertFalse($options->getLowQualityMicrophone());
    $this->assertTrue($options->getPacketLoss());

    $data = $options->getData();
    $this->assertEquals('proj-123', $data['project_id']);
    $this->assertEquals('test-agent', $data['agent_name']);
    $this->assertEquals(5, $data['num_simulations']);
    $this->assertEquals('us-east-1', $data['region']);
    $this->assertEquals(2, $data['concurrency']);
    $this->assertEquals(SimulationMode::SIMULATION_MODE_AUDIO, $data['mode']);
    $this->assertTrue($data['background_noise']);
    $this->assertFalse($data['low_quality_microphone']);
    $this->assertTrue($data['packet_loss']);

    // The data must construct a valid protobuf request.
    $request = new SimulationRun\Create\Request($data);
    $this->assertEquals('proj-123', $request->getProjectId());
    $this->assertEquals(5, $request->getNumSimulations());
    $this->assertTrue($request->getBackgroundNoise());
    $this->assertFalse($request->getLowQualityMicrophone());
    $this->assertTrue($request->getPacketLoss());
  }

  /**
   * Tests SimulationRunOptions with snake_case constructor properties.
   */
  public function testSimulationRunOptionsSnakeCase(): void {
    $options = new SimulationRunOptions([
      'project_id' => 'proj-123',
      'agent_name' => 'test-agent',
      'num_simulations' => 3,
      'background_noise' => TRUE,
    ]);

    $this->assertEquals('proj-123', $options->getProjectId());
    $this->assertEquals('test-agent', $options->getAgentName());
    $this->assertEquals(3, $options->getNumSimulations());
    $this->assertTrue($options->getBackgroundNoise());
  }

  /**
   * Tests that scenario tag map keys survive the options constructor.
   */
  public function testSimulationRunOptionsConstructorPreservesTagKeys(): void {
    $options = new SimulationRunOptions([
      'project_id' => 'proj-123',
      'agent_name' => 'test-agent',
      'scenarios' => [
        [
          'label' => 'From constructor',
          'tags' => ['keep_my_case' => 'v'],
        ],
      ],
    ]);

    $data = $options->getData();
    $scenario = $data['scenario_group']->getScenarios()[0];
    $this->assertEquals('From constructor', $scenario->getLabel());
    $this->assertEquals('v', $scenario->getTags()['keep_my_case']);
  }

  /**
   * Tests SimulationRunOptions with an inline scenario group.
   */
  public function testSimulationRunOptionsWithScenarios(): void {
    $options = (new SimulationRunOptions())
      ->setProjectId('proj-123')
      ->setAgentName('test-agent')
      ->setScenarioGroupName('my-group')
      ->setScenarios([
        (new SimulationScenario())
          ->setLabel('Greeting test')
          ->setInstructions('Greet the agent')
          ->setAgentExpectations('Agent responds with a greeting')
          ->setTags(['myTagKey' => 'value'])
          ->setUserdata('{"input": 1}'),
        [
          'label' => 'Raw array scenario',
          'instructions' => 'Say hello',
          'agent_expectations' => 'Responds',
          'tags' => ['keepMyCase' => 'yes'],
        ],
      ]);

    $data = $options->getData();
    $this->assertArrayNotHasKey('num_simulations', $data);
    // Unset impairment flags are omitted rather than sent as FALSE.
    $this->assertArrayNotHasKey('background_noise', $data);
    $this->assertArrayNotHasKey('low_quality_microphone', $data);
    $this->assertArrayNotHasKey('packet_loss', $data);
    $this->assertInstanceOf(\Livekit\ScenarioGroup::class, $data['scenario_group']);
    $this->assertEquals('my-group', $data['scenario_group']->getName());
    $this->assertCount(2, $data['scenario_group']->getScenarios());

    $first = $data['scenario_group']->getScenarios()[0];
    $this->assertEquals('Greeting test', $first->getLabel());
    $this->assertEquals('value', $first->getTags()['myTagKey']);
    $this->assertEquals('{"input": 1}', $first->getUserdata());

    // Tag map keys of raw array scenarios must not be case-converted.
    $second = $data['scenario_group']->getScenarios()[1];
    $this->assertEquals('Raw array scenario', $second->getLabel());
    $this->assertEquals('Responds', $second->getAgentExpectations());
    $this->assertEquals('yes', $second->getTags()['keepMyCase']);

    // The data must construct a valid protobuf request.
    $request = new SimulationRun\Create\Request($data);
    $this->assertEquals('my-group', $request->getScenarioGroup()->getName());
  }

  /**
   * Tests SimulationRunOptions validation errors.
   */
  public function testSimulationRunOptionsValidation(): void {
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('The project ID is required.');
    (new SimulationRunOptions())->setAgentName('a')->getData();
  }

  /**
   * Tests that a run needs no agent name: SIP runs dial out, and an empty
   * name targets an agent without one.
   */
  public function testSimulationRunOptionsWithoutAgentName(): void {
    $data = (new SimulationRunOptions())
      ->setProjectId('p')
      ->setSipCallTo('+15551112222')
      ->setScenarios([['label' => 'Call']])
      ->getData();
    $this->assertArrayNotHasKey('agent_name', $data);
    $this->assertSame('+15551112222', $data['sip_call_to']);

    $data = (new SimulationRunOptions())
      ->setProjectId('p')
      ->setAgentName('')
      ->setNumSimulations(1)
      ->getData();
    $this->assertArrayNotHasKey('agent_name', $data);
  }

  /**
   * Tests that the number of simulations is required without scenarios.
   */
  public function testSimulationRunOptionsRequiresNumSimulations(): void {
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('The number of simulations is required when no scenarios are provided.');
    (new SimulationRunOptions())->setProjectId('p')->setAgentName('a')->getData();
  }

  /**
   * Tests the SimulationScenario class.
   */
  public function testSimulationScenario(): void {
    $scenario = (new SimulationScenario())
      ->setLabel('My scenario')
      ->setInstructions('Do something')
      ->setAgentExpectations('Does it')
      ->setTags(['tagKey' => 'tagValue'])
      ->setUserdata('{"target": true}');

    $this->assertEquals('My scenario', $scenario->getLabel());
    $this->assertEquals('Do something', $scenario->getInstructions());
    $this->assertEquals('Does it', $scenario->getAgentExpectations());
    $this->assertEquals(['tagKey' => 'tagValue'], $scenario->getTags());
    $this->assertEquals('{"target": true}', $scenario->getUserdata());

    $data = $scenario->getData();
    $this->assertEquals('My scenario', $data['label']);
    $this->assertEquals('Do something', $data['instructions']);
    $this->assertEquals('Does it', $data['agent_expectations']);
    $this->assertEquals(['tagKey' => 'tagValue'], $data['tags']);
    $this->assertEquals('{"target": true}', $data['userdata']);

    $proto = $scenario->toProto();
    $this->assertInstanceOf(Scenario::class, $proto);
    $this->assertEquals('My scenario', $proto->getLabel());
    $this->assertEquals('tagValue', $proto->getTags()['tagKey']);
  }

  /**
   * Tests that all request messages used by the client can be constructed.
   *
   * This guards against the generated code and the wrapper drifting apart:
   * an unknown field name or a missing generated dependency throws here.
   */
  public function testRequestConstruction(): void {
    $confirm = new SimulationRun\ConfirmSourceUpload\Request([
      'project_id' => 'p',
      'simulation_run_id' => 'r',
      'code_entrypoint' => 'agent.py',
    ]);
    $this->assertEquals('agent.py', $confirm->getCodeEntrypoint());

    $get = new SimulationRun\Get\Request([
      'project_id' => 'p',
      'simulation_run_id' => 'r',
    ]);
    $this->assertEquals('r', $get->getSimulationRunId());

    $list = new SimulationRun\PBList\Request([
      'project_id' => 'p',
      'status' => SimulationRun\Status::STATUS_RUNNING,
      'page_token' => new TokenPagination(['token' => 'next']),
      'start_time' => new Timestamp(['seconds' => 1700000000]),
      'end_time' => new Timestamp(['seconds' => 1700003600]),
      'agent_name' => 'my-agent',
    ]);
    $this->assertEquals('next', $list->getPageToken()->getToken());
    $this->assertEquals(1700000000, $list->getStartTime()->getSeconds());
    $this->assertEquals('my-agent', $list->getAgentName());

    $counts = new SimulationRun\Counts\Request([
      'project_id' => 'p',
      'start_time' => new Timestamp(['seconds' => 1700000000]),
      'end_time' => new Timestamp(['seconds' => 1700003600]),
      'status' => SimulationRun\Status::STATUS_COMPLETED,
      'agent_name' => 'my-agent',
    ]);
    $this->assertEquals(1700003600, $counts->getEndTime()->getSeconds());
    $this->assertEquals(SimulationRun\Status::STATUS_COMPLETED, $counts->getStatus());

    $cancel = new SimulationRun\Cancel\Request([
      'project_id' => 'p',
      'simulation_run_id' => 'r',
    ]);
    $this->assertEquals('p', $cancel->getProjectId());

    $fromSession = new Scenario\CreateFromSession\Request([
      'project_id' => 'p',
      'room_id' => 'room',
      'region' => 'us-east-1',
    ]);
    $this->assertEquals('room', $fromSession->getRoomId());
  }

}
