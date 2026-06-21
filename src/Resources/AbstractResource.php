<?php

declare(strict_types=1);

namespace Scout\Resources;

use Scout\Client;

/** Base class for resource groups. Holds the client and shared helpers. */
abstract class AbstractResource
{
    private const ITEM_KEYS = ['items', 'data', 'results', 'searches', 'runs', 'jobs', 'monitors'];

    protected Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * Stream a GET SSE endpoint, invoking $onEvent with each event's decoded JSON.
     */
    protected function streamSse(string $path, callable $onEvent): void
    {
        $this->client->stream('GET', $path, null, static function (array $evt) use ($onEvent) {
            if ($evt['data'] === '[DONE]') {
                return;
            }
            $onEvent(json_decode($evt['data'], true));
        });
    }

    /**
     * Lazily walk every item across pages of an offset-paginated endpoint.
     *
     * @return \Generator<int,mixed>
     */
    protected function paginate(string $path, int $limit = 50): \Generator
    {
        $offset = 0;
        while (true) {
            $page = $this->client->request('GET', $path, null, ['limit' => $limit, 'offset' => $offset]);
            $items = $this->extractItems($page);
            foreach ($items as $item) {
                yield $item;
            }
            if (count($items) < $limit) {
                return;
            }
            $offset += count($items);
        }
    }

    /**
     * @param mixed $payload
     * @return array<int,mixed>
     */
    protected function extractItems($payload): array
    {
        if (is_array($payload)) {
            if (array_is_list($payload)) {
                return $payload;
            }
            foreach (self::ITEM_KEYS as $key) {
                if (isset($payload[$key]) && is_array($payload[$key])) {
                    return $payload[$key];
                }
            }
            foreach ($payload as $value) {
                if (is_array($value) && array_is_list($value)) {
                    return $value;
                }
            }
        }
        return [];
    }
}
