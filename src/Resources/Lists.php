<?php

declare(strict_types=1);

namespace Scout\Resources;

use Scout\Client;

/**
 * Find-all ("lists"): build a list of entities matching a query, then enrich
 * or extend the run.
 */
class Lists extends AbstractResource
{
    /** Operations on async find-all runs. */
    public ListRuns $runs;

    public function __construct(Client $client)
    {
        parent::__construct($client);
        $this->runs = new ListRuns($client);
    }

    /**
     * Run a find-all synchronously.
     *
     * @param array<string,mixed> $params
     * @return mixed
     */
    public function create(array $params)
    {
        return $this->client->request('POST', '/v1/lists', $params);
    }

    /**
     * Start an async find-all run; poll runs->get(id) for progress.
     *
     * @param array<string,mixed> $params
     * @return mixed
     */
    public function run(array $params)
    {
        return $this->client->request('POST', '/v1/lists/runs', $params);
    }
}
