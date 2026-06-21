<?php

declare(strict_types=1);

namespace Scout\Resources;

/** Whole-site operations: crawl and sitemap discovery. */
class Site extends AbstractResource
{
    /** @param array<string,mixed> $params @return mixed */
    public function crawl(array $params)
    {
        return $this->client->request('POST', '/v1/site/crawl', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function map(array $params)
    {
        return $this->client->request('POST', '/v1/site/map', $params);
    }
}
