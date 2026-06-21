<?php

declare(strict_types=1);

// Self-contained end-to-end test. Spawns the mock server (php -S), exercises
// the SDK over real HTTP via cURL, and exits non-zero on any failure.
// Run with: php tests/EndToEndTest.php

require __DIR__ . '/../src/Exceptions.php';
require __DIR__ . '/../src/Resources/AbstractResource.php';
foreach (
    ['Search', 'Page', 'Extract', 'Company', 'ListRuns', 'Lists',
     'Products', 'Site', 'Jobs', 'Monitors', 'ChatCompletions', 'Chat'] as $resource
) {
    require __DIR__ . "/../src/Resources/{$resource}.php";
}
require __DIR__ . '/../src/Client.php';

$failures = 0;
function check(bool $cond, string $message): void
{
    global $failures;
    if ($cond) {
        echo "ok - {$message}\n";
    } else {
        echo "FAIL - {$message}\n";
        $failures++;
    }
}

$port = 8799;
@unlink(sys_get_temp_dir() . '/scout_php_test_flaky');

$server = proc_open(
    'php -S 127.0.0.1:' . $port . ' ' . escapeshellarg(__DIR__ . '/server.php'),
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
    $pipes
);

// Wait for the server to accept connections.
for ($i = 0; $i < 50; $i++) {
    $conn = @fsockopen('127.0.0.1', $port);
    if ($conn) {
        fclose($conn);
        break;
    }
    usleep(100_000);
}

try {
    $scout = new Scout\Client([
        'api_key' => 'sk_live_xyz',
        'base_url' => "http://127.0.0.1:{$port}",
        'max_retries' => 3,
    ]);

    $r = $scout->search->create(['queries' => ['hello world'], 'depth' => 'standard']);
    check($r['auth'] === 'Bearer sk_live_xyz', 'auth header sent');
    check(!empty($r['idem']), 'idempotency key sent on write');
    check($r['echo']['depth'] === 'standard', 'request body echoed');

    $g = $scout->search->list(5);
    check($g['items'] === [['id' => 1]], 'GET list returns items');

    $request = new ReflectionMethod($scout, 'request');
    $request->setAccessible(true);

    $flaky = $request->invoke($scout, 'POST', '/v1/flaky', []);
    check($flaky['ok'] === true && $flaky['tries'] === 3, 'retry on 500 recovers');

    try {
        $request->invoke($scout, 'POST', '/v1/nope', []);
        check(false, '401 should throw');
    } catch (Scout\AuthenticationException $e) {
        check(
            $e->status === 401
                && $e->requestId === 'req_abc123'
                && str_contains($e->getMessage(), 'invalid api key'),
            '401 maps to AuthenticationException with request id'
        );
    }

    $items = iterator_to_array($scout->search->iterate(5));
    check(count($items) === 1, 'pagination generator walks pages');

    $chunks = [];
    $scout->chat->completions->stream(
        ['messages' => [['role' => 'user', 'content' => 'hi']]],
        function ($c) use (&$chunks) {
            $chunks[] = $c['choices'][0]['delta']['content'];
        }
    );
    check($chunks === ['Hel', 'lo'], 'chat stream yields deltas');

    $types = [];
    $scout->search->streamEvents('abc', function ($e) use (&$types) {
        $types[] = $e['type'];
    });
    check($types === ['run.progress', 'run.completed'], 'streamEvents yields parsed events');
} finally {
    proc_terminate($server);
    proc_close($server);
}

echo $failures === 0 ? "\nALL PASSED\n" : "\n{$failures} FAILED\n";
exit($failures === 0 ? 0 : 1);
