<?php

declare(strict_types=1);

namespace Scout\Resources;

/** Company enrichment: profiles, logos, fonts, industry codes, styleguide. */
class Company extends AbstractResource
{
    /** @param array<string,mixed> $params @return mixed */
    public function enrich(array $params)
    {
        return $this->client->request('POST', '/v1/company', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function byEmail(array $params)
    {
        return $this->client->request('POST', '/v1/company/by-email', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function byName(array $params)
    {
        return $this->client->request('POST', '/v1/company/by-name', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function byTicker(array $params)
    {
        return $this->client->request('POST', '/v1/company/by-ticker', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function simple(array $params)
    {
        return $this->client->request('POST', '/v1/company/simple', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function fonts(array $params)
    {
        return $this->client->request('POST', '/v1/company/fonts', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function styleguide(array $params)
    {
        return $this->client->request('POST', '/v1/company/styleguide', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function logo(array $params)
    {
        return $this->client->request('POST', '/v1/company/logo', $params);
    }
}
