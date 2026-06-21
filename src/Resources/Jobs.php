<?php

declare(strict_types=1);

namespace Scout\Resources;

/** Async tasks ("jobs"): submit a task, then poll or stream events. */
class Jobs extends AbstractResource
{
    /** @param array<string,mixed> $params @return mixed */
    public function create(array $params)
    {
        return $this->client->request('POST', '/v1/jobs', $params);
    }

    /** @return mixed */
    public function list(?int $limit = null, ?int $offset = null)
    {
        return $this->client->request('GET', '/v1/jobs', null, ['limit' => $limit, 'offset' => $offset]);
    }

    /** @return \Generator<int,mixed> */
    public function iterate(int $limit = 50): \Generator
    {
        return $this->paginate('/v1/jobs', $limit);
    }

    /** @return mixed */
    public function get(string $taskId)
    {
        return $this->client->request('GET', '/v1/jobs/' . rawurlencode($taskId));
    }

    /** @return mixed */
    public function cancel(string $taskId)
    {
        return $this->client->request('POST', '/v1/jobs/' . rawurlencode($taskId) . '/cancel');
    }

    /** @return mixed */
    public function events(string $taskId)
    {
        return $this->client->request('GET', '/v1/jobs/' . rawurlencode($taskId) . '/events');
    }

    /** Stream a job's progress events live (SSE). */
    public function streamEvents(string $taskId, callable $onEvent): void
    {
        $this->streamSse('/v1/jobs/' . rawurlencode($taskId) . '/events', $onEvent);
    }

    /** @param array<string,mixed> $body @return mixed */
    public function startRun(array $body = [])
    {
        return $this->client->request('POST', '/v1/jobs/runs', $body);
    }

    /** @return mixed */
    public function runResult(string $runId)
    {
        return $this->client->request('GET', '/v1/jobs/runs/' . rawurlencode($runId));
    }

    /** @return mixed */
    public function runEvents(string $runId)
    {
        return $this->client->request('GET', '/v1/jobs/runs/' . rawurlencode($runId) . '/events');
    }
}
