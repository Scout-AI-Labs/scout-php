# Scout PHP SDK

Official PHP SDK for the [Scout](https://usescout.sh) web-intelligence API — search, scrape, screenshot, extract, crawl, and company enrichment.

- **Zero Composer dependencies.** Built on the native `curl` and `json` extensions.
- **Resilient.** Automatic retries with backoff + jitter, configurable timeouts, idempotency keys.

## Requirements

- PHP 8.1+ with the `curl` and `json` extensions.

## Installation

```sh
composer require scout-ai/sdk
```

## Authentication

Create an API key in the [Scout dashboard](https://usescout.sh). The client reads `SCOUT_API_KEY` from the environment by default:

```php
use Scout\Client;

$scout = new Client();                          // uses SCOUT_API_KEY
$scout = new Client(['api_key' => 'sk_...']);   // or pass it explicitly
```

## Quickstart

```php
require 'vendor/autoload.php';

use Scout\Client;

$scout = new Client();

$results = $scout->search->create([
    'queries' => ['best climate tech startups 2026'],
    'depth'   => 'standard',
    'country' => 'us',
]);

print_r($results);
```

## Examples

```php
// Scrape a page to Markdown
$page = $scout->page->markdown(['url' => 'https://example.com']);

// Screenshot
$shot = $scout->page->screenshot(['url' => 'https://example.com', 'full_page' => true, 'format' => 'png']);

// Structured extraction
$data = $scout->extract->create([
    'urls' => ['https://example.com/pricing'],
    'output_schema' => ['type' => 'object', 'properties' => ['plans' => ['type' => 'array']]],
]);

// Company enrichment + logo
$company = $scout->company->enrich(['domain' => 'stripe.com']);
$logo = $scout->company->logo(['domain' => 'stripe.com', 'format' => 'svg']);

// Crawl a site
$crawl = $scout->site->crawl(['start_url' => 'https://example.com', 'max_pages' => 50]);

// Chat completion grounded with web search
$completion = $scout->chat->completions->create([
    'messages' => [['role' => 'user', 'content' => 'Summarize the latest on EU AI regulation.']],
    'web_search' => true,
]);
```

## Error handling

Every failure is a `Scout\ScoutException`. HTTP errors map to a specific subclass by status code, each carrying `$status`, `$requestId`, `$errorCode`, and the parsed `$body`:

```php
use Scout\RateLimitException;
use Scout\AuthenticationException;
use Scout\ScoutException;

try {
    $scout->search->create(['queries' => ['...']]);
} catch (RateLimitException $e) {
    echo "Slow down. Retry-After: " . ($e->headers['retry-after'] ?? '');
} catch (AuthenticationException $e) {
    echo "Check your API key.";
} catch (ScoutException $e) {
    echo "{$e->status} {$e->requestId} {$e->getMessage()}";
}
```

| Status | Exception class |
|--------|-----------------|
| 400 | `BadRequestException` |
| 401 | `AuthenticationException` |
| 402 | `InsufficientCreditsException` |
| 403 | `PermissionDeniedException` |
| 404 | `NotFoundException` |
| 409 | `ConflictException` |
| 422 | `UnprocessableEntityException` |
| 429 | `RateLimitException` |
| >=500 | `InternalServerException` |
| network | `ConnectionException` / `TimeoutException` |

All exception classes live in the `Scout` namespace.

## Retries & timeouts

Transient failures (connection errors, timeouts, 408/409/429/5xx) are retried automatically — **2 times by default**, with exponential backoff + jitter, honoring `Retry-After`. Write methods send an auto-generated `Idempotency-Key`.

```php
$scout = new Client(['timeout' => 30, 'max_retries' => 4]);
```

## Auto-pagination

List endpoints return a `Generator` that walks every page for you:

```php
foreach ($scout->search->iterate() as $run) {
    print_r($run);
}
```

## Versioning

This SDK follows [SemVer](https://semver.org/) and sends the targeted Scout API version on every request; see [`CHANGELOG.md`](./CHANGELOG.md).

## Contributing

Issues and pull requests are welcome at [Scout-AI-Labs/scout-php](https://github.com/Scout-AI-Labs/scout-php).

## License

[MIT](./LICENSE)
