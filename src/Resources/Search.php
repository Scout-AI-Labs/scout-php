<?php

declare(strict_types=1);

namespace Scout\Resources;

/** Web search, agentic AI queries, and search-run history. */
class Search extends AbstractResource
{
    /**
     * Run a web search. Pass ['queries' => [...]] plus optional depth, country, etc.
     *
     * @param array<string,mixed> $params
     * @return mixed
     */
    public function create(array $params)
    {
        return $this->client->request('POST', '/v1/search', $params);
    }

    /**
     * Answer a natural-language question by reading a page (and its links).
     *
     * @param array<string,mixed> $params
     * @return mixed
     */
    public function aiQuery(array $params)
    {
        return $this->client->request('POST', '/v1/ai-query', $params);
    }

    /** @return mixed */
    public function list(?int $limit = null, ?int $offset = null)
    {
        return $this->client->request('GET', '/v1/searches', null, ['limit' => $limit, 'offset' => $offset]);
    }

    /** @return \Generator<int,mixed> */
    public function iterate(int $limit = 50): \Generator
    {
        return $this->paginate('/v1/searches', $limit);
    }

    /** @return mixed */
    public function get(string $searchId)
    {
        return $this->client->request('GET', '/v1/searches/' . rawurlencode($searchId));
    }

    /** @return mixed */
    public function cancel(string $searchId)
    {
        return $this->client->request('POST', '/v1/searches/' . rawurlencode($searchId) . '/cancel');
    }

    /** @return mixed */
    public function events(string $searchId)
    {
        return $this->client->request('GET', '/v1/searches/' . rawurlencode($searchId) . '/events');
    }

    /** Stream a deep-search run's progress events live (SSE). */
    public function streamEvents(string $searchId, callable $onEvent): void
    {
        $this->streamSse('/v1/searches/' . rawurlencode($searchId) . '/events', $onEvent);
    }
}
