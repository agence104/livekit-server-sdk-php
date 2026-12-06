<?php

namespace Agence104\LiveKit\Tests;

/**
 * Runs decoding scenarios in a PHP process without bcmath and protobuf.
 *
 * The test process usually has bcmath loaded, so the paths taken without a
 * decoder extension run in a child `php -n` process, which loads no php.ini
 * and so no shared extensions. See tests/fixtures/decode-without-extensions.php.
 */
trait RunsWithoutDecoderTrait {

  /**
   * Runs a scenario without the decoder extensions and returns its result.
   *
   * Skips the test when this PHP has bcmath or protobuf compiled in, as no
   * process can then run without them.
   *
   * @param string $scenario
   *   The scenario name, as defined in the fixture script.
   *
   * @return array
   *   The exception class and message the scenario threw, under the `error`
   *   and `message` keys, both NULL when it threw nothing.
   */
  private function runWithoutDecoder(string $scenario): array {
    // Without php.ini, shared extensions such as ctype are missing too, so
    // load again every shared extension this process has, except the two.
    $command = [PHP_BINARY, '-n', '-r', 'echo json_encode(get_loaded_extensions());'];
    $builtIn = json_decode($this->runPhp($command)[0], TRUE);
    $this->assertIsArray($builtIn, 'Could not list the built-in extensions.');
    $shared = array_diff(get_loaded_extensions(), $builtIn, ['bcmath', 'protobuf']);

    $command = [
      PHP_BINARY,
      '-n',
      '-d', 'display_errors=stderr',
      '-d', 'display_startup_errors=0',
      '-d', 'extension_dir=' . ini_get('extension_dir'),
    ];
    foreach ($shared as $extension) {
      // Zend extensions such as OPcache and Xdebug are not needed.
      if (!preg_match('/\s/', $extension) && strtolower($extension) !== 'xdebug') {
        array_push($command, '-d', 'extension=' . strtolower($extension));
      }
    }
    array_push($command, __DIR__ . '/fixtures/decode-without-extensions.php', $scenario);
    [$output, $errors, $exitCode] = $this->runPhp($command);

    $result = json_decode($output, TRUE);
    $this->assertSame(0, $exitCode, "The scenario process failed: $errors$output");
    $this->assertIsArray($result, "The scenario printed no result: $errors$output");
    if ($result['bcmath'] || $result['protobuf']) {
      $this->markTestSkipped('This PHP has bcmath or protobuf compiled in.');
    }
    return $result;
  }

  /**
   * Runs a PHP command and returns its output.
   *
   * @param string[] $command
   *   The command and its arguments.
   *
   * @return array
   *   The standard output, the error output and the exit code.
   */
  private function runPhp(array $command): array {
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $this->assertIsResource($process, 'Could not start a PHP process.');
    $output = (string) stream_get_contents($pipes[1]);
    $errors = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [$output, $errors, proc_close($process)];
  }

}
