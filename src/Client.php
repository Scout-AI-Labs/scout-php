<?php

declare(strict_types=1);

namespace Scout;

use Scout\Resources\Search;
use Scout\Resources\Page;
use Scout\Resources\Extract;
use Scout\Resources\Company;
use Scout\Resources\Lists;
use Scout\Resources\Products;
use Scout\Resources\Site;
use Scout\Resources\Jobs;
use Scout\Resources\Monitors;
use Scout\Resources\Chat;

/**
 * Client for the Scout web-intelligence API.
 *
 *   $scout = new Scout\Client();              // reads SCOUT_API_KEY
 *   $scout->search->create(['queries' => ['climate tech startups']]);
 *
 * Built on the native cURL and JSON extensions.
 */
class Client
{
    public const VERSION = '0.1.0';
    public const API_VERSION = '2026-06-21';

    private const DEFAULT_BASE_URL = 'https://core.usescout.sh';
    private const DEFAULT_TIMEOUT = 60;
    private const DEFAULT_MAX_RETRIES = 2;
    private const RETRY_STATUSES = [408, 409, 429, 500, 502, 503, 504];

    private string $apiKey;
    private string $baseUrl;
    private int $timeout;
    private int $maxRetries;
    /** @var array<string,string> */
    private array $defaultHeaders;

    public Search $search;
    public Page $page;
    public Extract $extract;
    public Company $company;
    public Lists $lists;
    public Products $products;
    public Site $site;
    public Jobs $jobs;
    public Monitors $monitors;
    public Chat $chat;

    /**
     * @param array{api_key?:string,base_url?:string,timeout?:int,max_retries?:int,default_headers?:array<string,string>} $config
     */
    public function __construct(array $config = [])
    {
        $apiKey = $config['api_key'] ?? getenv('SCOUT_API_KEY') ?: '';
        if ($apiKey === '') {
            throw new ScoutException('Missing API key. Pass ["api_key" => ...] or set SCOUT_API_KEY.');
        }
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($config['base_url'] ?? self::DEFAULT_BASE_URL, '/');
        $this->timeout = $config['timeout'] ?? self::DEFAULT_TIMEOUT;
        $this->maxRetries = $config['max_retries'] ?? self::DEFAULT_MAX_RETRIES;
        $this->defaultHeaders = $config['default_headers'] ?? [];

        // Resource groups - a faithful 1:1 mirror of the REST API tags.
        $this->search = new Search($this);
        $this->page = new Page($this);
        $this->extract = new Extract($this);
        $this->company = new Company($this);
        $this->lists = new Lists($this);
        $this->products = new Products($this);
        $this->site = new Site($this);
        $this->jobs = new Jobs($this);
        $this->monitors = new Monitors($this);
        $this->chat = new Chat($this);
    }

    /**
     * Issue a request with retries and typed error mapping. Internal.
     *
     * @param array<string,mixed>|null $body
     * @param array<string,mixed>|null $query
     * @return mixed
     */
    public function request(string $method, string $path, ?array $body = null, ?array $query = null)
    {
        $url = $this->baseUrl . $path;
        if ($query) {
            $filtered = array_filter($query, static fn ($v) => $v !== null);
            if ($filtered) {
                $url .= '?' . http_build_query($filtered);
            }
        }

        $isWrite = $method !== 'GET';
        $bodyJson = ($body !== null && $method !== 'GET') ? json_encode($body) : null;
        $headers = $this->buildHeaders($bodyJson !== null, $isWrite);

        $attempt = 0;
        while (true) {
            try {
                return $this->attempt($method, $url, $headers, $bodyJson);
            } catch (ScoutException $e) {
                if (!$this->isRetriable($e) || $attempt >= $this->maxRetries) {
                    throw $e;
                }
                usleep((int) ($this->backoffSeconds($attempt, $e) * 1_000_000));
                $attempt++;
            }
        }
    }

    /**
     * Open a streaming (SSE) request, invoking $onEvent for each
     * ['event' => ?string, 'data' => string] record. Internal.
     *
     * @param array<string,mixed>|null $body
     */
    public function stream(string $method, string $path, ?array $body, callable $onEvent): void
    {
        $url = $this->baseUrl . $path;
        $isWrite = $method !== 'GET';
        $bodyJson = ($body !== null && $isWrite) ? json_encode($body) : null;
        $headers = $this->buildHeaders($bodyJson !== null, $isWrite);
        $headers = array_map(
            static fn ($h) => str_starts_with($h, 'Accept:') ? 'Accept: text/event-stream' : $h,
            $headers
        );

        $buffer = '';
        $errorBody = '';
        $respHeaders = [];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$respHeaders) {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, $data) use (&$buffer, &$errorBody, $onEvent) {
                if ((int) curl_getinfo($ch, CURLINFO_HTTP_CODE) >= 400) {
                    $errorBody .= $data;
                    return strlen($data);
                }
                $buffer .= str_replace("\r\n", "\n", $data);
                while (($idx = strpos($buffer, "\n\n")) !== false) {
                    $raw = substr($buffer, 0, $idx);
                    $buffer = substr($buffer, $idx + 2);
                    $evt = $this->parseSseBlock($raw);
                    if ($evt !== null) {
                        $onEvent($evt);
                    }
                }
                return strlen($data);
            },
        ]);
        if ($bodyJson !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyJson);
        }

        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($ok === false) {
            $errno = curl_errno($ch);
            $err = curl_error($ch);
            curl_close($ch);
            if ($errno === CURLE_OPERATION_TIMEOUTED) {
                throw new TimeoutException("Request timed out: {$err}");
            }
            throw new ConnectionException($err);
        }
        curl_close($ch);

        if ($status >= 400) {
            $parsed = $errorBody !== '' ? (json_decode($errorBody, true) ?? $errorBody) : null;
            throw apiExceptionFromStatus(
                $status,
                $this->errorMessage($parsed, $status),
                $respHeaders['x-request-id'] ?? null,
                $parsed,
                $this->errorCode($parsed),
                $respHeaders
            );
        }

        $evt = $this->parseSseBlock($buffer);
        if ($evt !== null) {
            $onEvent($evt);
        }
    }

    /**
     * @return array{event:?string,data:string}|null
     */
    private function parseSseBlock(string $raw): ?array
    {
        $event = null;
        $data = [];
        foreach (explode("\n", $raw) as $line) {
            if ($line === '' || str_starts_with($line, ':')) {
                continue;
            }
            $pos = strpos($line, ':');
            if ($pos === false) {
                continue;
            }
            $field = substr($line, 0, $pos);
            $value = substr($line, $pos + 1);
            if (str_starts_with($value, ' ')) {
                $value = substr($value, 1);
            }
            if ($field === 'event') {
                $event = $value;
            } elseif ($field === 'data') {
                $data[] = $value;
            }
        }
        return $data === [] ? null : ['event' => $event, 'data' => implode("\n", $data)];
    }

    /**
     * @param array<int,string> $headers
     * @return mixed
     */
    private function attempt(string $method, string $url, array $headers, ?string $bodyJson)
    {
        $respHeaders = [];
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$respHeaders) {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return strlen($line);
            },
        ]);
        if ($bodyJson !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyJson);
        }

        $raw = curl_exec($ch);
        if ($raw === false) {
            $errno = curl_errno($ch);
            $err = curl_error($ch);
            curl_close($ch);
            if ($errno === CURLE_OPERATION_TIMEOUTED) {
                throw new TimeoutException("Request timed out after {$this->timeout}s: {$err}");
            }
            throw new ConnectionException($err);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $this->parseResponse($status, (string) $raw, $respHeaders);
    }

    /**
     * @param array<string,string> $headers
     * @return mixed
     */
    private function parseResponse(int $status, string $raw, array $headers)
    {
        $requestId = $headers['x-request-id'] ?? null;
        $parsed = null;
        if ($raw !== '') {
            $ctype = $headers['content-type'] ?? '';
            if (strpos($ctype, 'json') !== false) {
                $decoded = json_decode($raw, true);
                $parsed = json_last_error() === JSON_ERROR_NONE ? $decoded : $raw;
            } else {
                $parsed = $raw;
            }
        }

        if ($status >= 200 && $status < 300) {
            return $parsed;
        }

        throw apiExceptionFromStatus(
            $status,
            $this->errorMessage($parsed, $status),
            $requestId,
            $parsed,
            $this->errorCode($parsed),
            $headers
        );
    }

    /** @return array<int,string> */
    private function buildHeaders(bool $hasBody, bool $isWrite): array
    {
        $h = [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
            'User-Agent: scout-php/' . self::VERSION,
            'Scout-Version: ' . self::API_VERSION,
        ];
        foreach ($this->defaultHeaders as $k => $v) {
            $h[] = "{$k}: {$v}";
        }
        if ($hasBody) {
            $h[] = 'Content-Type: application/json';
        }
        if ($isWrite) {
            $h[] = 'Idempotency-Key: ' . $this->uuid();
        }
        return $h;
    }

    private function isRetriable(ScoutException $e): bool
    {
        if ($e instanceof ConnectionException) {
            return true;
        }
        return $e->status !== null && in_array($e->status, self::RETRY_STATUSES, true);
    }

    private function backoffSeconds(int $attempt, ScoutException $e): float
    {
        $retryAfter = $e->headers['retry-after'] ?? null;
        if ($retryAfter !== null && is_numeric($retryAfter)) {
            return min((float) $retryAfter, 60.0);
        }
        $base = min(0.5 * (2 ** $attempt), 8.0);
        return $base * (0.5 + (mt_rand() / mt_getrandmax()) * 0.5);
    }

    /**
     * @param mixed $body
     */
    private function errorMessage($body, int $status): string
    {
        if (is_array($body)) {
            foreach (['detail', 'error', 'message'] as $key) {
                $val = $body[$key] ?? null;
                if (is_string($val)) {
                    return $val;
                }
                if (is_array($val) && isset($val['message']) && is_string($val['message'])) {
                    return $val['message'];
                }
            }
        }
        if (is_string($body) && $body !== '') {
            return $body;
        }
        return "Scout API returned HTTP {$status}";
    }

    /**
     * @param mixed $body
     */
    private function errorCode($body): ?string
    {
        if (is_array($body)) {
            if (isset($body['code']) && is_string($body['code'])) {
                return $body['code'];
            }
            if (isset($body['error']['code']) && is_string($body['error']['code'])) {
                return $body['error']['code'];
            }
        }
        return null;
    }

    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
