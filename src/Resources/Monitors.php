<?php

declare(strict_types=1);

namespace Scout\Resources;

/** Scheduled searches ("monitors"): run a query on a cadence, deliver via webhook. */
class Monitors extends AbstractResource
{
    /** @param array<string,mixed> $params @return mixed */
    public function create(array $params)
    {
        return $this->client->request('POST', '/v1/monitors', $params);
    }

    /** @return mixed */
    public function list(?int $limit = null, ?int $offset = null)
    {
        return $this->client->request('GET', '/v1/monitors', null, ['limit' => $limit, 'offset' => $offset]);
    }

    /** @return \Generator<int,mixed> */
    public function iterate(int $limit = 50): \Generator
    {
        return $this->paginate('/v1/monitors', $limit);
    }

    /** @return mixed */
    public function get(string $monitorId)
    {
        return $this->client->request('GET', '/v1/monitors/' . rawurlencode($monitorId));
    }

    /** @param array<string,mixed> $params @return mixed */
    public function update(string $monitorId, array $params)
    {
        return $this->client->request('PATCH', '/v1/monitors/' . rawurlencode($monitorId), $params);
    }

    /** @return mixed */
    public function delete(string $monitorId)
    {
        return $this->client->request('DELETE', '/v1/monitors/' . rawurlencode($monitorId));
    }

    /** @return mixed */
    public function pause(string $monitorId)
    {
        return $this->client->request('POST', '/v1/monitors/' . rawurlencode($monitorId) . '/pause');
    }

    /** @return mixed */
    public function resume(string $monitorId)
    {
        return $this->client->request('POST', '/v1/monitors/' . rawurlencode($monitorId) . '/resume');
    }

    /** @return mixed */
    public function run(string $monitorId)
    {
        return $this->client->request('POST', '/v1/monitors/' . rawurlencode($monitorId) . '/run');
    }

    /** @return mixed */
    public function events(string $monitorId)
    {
        return $this->client->request('GET', '/v1/monitors/' . rawurlencode($monitorId) . '/events');
    }

    /** Stream a monitor's events live (SSE). */
    public function streamEvents(string $monitorId, callable $onEvent): void
    {
        $this->streamSse('/v1/monitors/' . rawurlencode($monitorId) . '/events', $onEvent);
    }
}
