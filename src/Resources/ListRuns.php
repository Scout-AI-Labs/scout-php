<?php

declare(strict_types=1);

namespace Scout\Resources;

/** Operations on async find-all runs. */
class ListRuns extends AbstractResource
{
    /** @return mixed */
    public function list(?int $limit = null, ?int $offset = null)
    {
        return $this->client->request('GET', '/v1/lists/runs', null, ['limit' => $limit, 'offset' => $offset]);
    }

    /** @return \Generator<int,mixed> */
    public function iterate(int $limit = 50): \Generator
    {
        return $this->paginate('/v1/lists/runs', $limit);
    }

    /** @return mixed */
    public function get(string $findallId)
    {
        return $this->client->request('GET', '/v1/lists/runs/' . rawurlencode($findallId));
    }

    /** @return mixed */
    public function cancel(string $findallId)
    {
        return $this->client->request('POST', '/v1/lists/runs/' . rawurlencode($findallId) . '/cancel');
    }

    /** @param array<string,mixed> $body @return mixed */
    public function enrich(string $findallId, array $body = [])
    {
        return $this->client->request('POST', '/v1/lists/runs/' . rawurlencode($findallId) . '/enrich', $body);
    }

    /** @param array<string,mixed> $body @return mixed */
    public function extend(string $findallId, array $body = [])
    {
        return $this->client->request('POST', '/v1/lists/runs/' . rawurlencode($findallId) . '/extend', $body);
    }

    /** @return mixed */
    public function events(string $findallId)
    {
        return $this->client->request('GET', '/v1/lists/runs/' . rawurlencode($findallId) . '/events');
    }

    /** Stream a find-all run's progress events live (SSE). */
    public function streamEvents(string $findallId, callable $onEvent): void
    {
        $this->streamSse('/v1/lists/runs/' . rawurlencode($findallId) . '/events', $onEvent);
    }
}
