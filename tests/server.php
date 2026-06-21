<?php

declare(strict_types=1);

// Mock Scout API for the end-to-end test, served by `php -S`.

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$raw = file_get_contents('php://input');
$body = $raw ? json_decode($raw, true) : [];

header('Content-Type: application/json');
header('X-Request-Id: req_abc123');

$counter = sys_get_temp_dir() . '/scout_php_test_flaky';

if ($path === '/v1/chat/completions') {
    header('Content-Type: text/event-stream');
    echo "data: {\"choices\":[{\"delta\":{\"content\":\"Hel\"}}]}\n\n";
    echo "data: {\"choices\":[{\"delta\":{\"content\":\"lo\"}}]}\n\n";
    echo "data: [DONE]\n\n";
    exit;
}
if (str_ends_with($path, '/events')) {
    header('Content-Type: text/event-stream');
    echo ": keepalive\n\n";
    echo "event: run.progress\ndata: {\"type\":\"run.progress\"}\n\n";
    echo "event: run.completed\ndata: {\"type\":\"run.completed\"}\n\n";
    exit;
}

if ($path === '/v1/search') {
    echo json_encode([
        'ok' => true,
        'auth' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
        'idem' => $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null,
        'echo' => $body,
    ]);
} elseif ($path === '/v1/flaky') {
    $n = (int) @file_get_contents($counter) + 1;
    file_put_contents($counter, (string) $n);
    if ($n < 3) {
        http_response_code(500);
        echo json_encode(['detail' => 'transient']);
    } else {
        echo json_encode(['ok' => true, 'tries' => $n]);
    }
} elseif ($path === '/v1/nope') {
    http_response_code(401);
    echo json_encode(['detail' => 'invalid api key']);
} elseif ($path === '/v1/searches') {
    echo json_encode(['items' => [['id' => 1]]]);
} else {
    http_response_code(404);
    echo '{}';
}
