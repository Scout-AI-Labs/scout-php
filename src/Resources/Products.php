<?php

declare(strict_types=1);

namespace Scout\Resources;

/** Product extraction from storefronts. */
class Products extends AbstractResource
{
    /** @param array<string,mixed> $params @return mixed */
    public function extract(array $params)
    {
        return $this->client->request('POST', '/v1/products', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function one(array $params)
    {
        return $this->client->request('POST', '/v1/products/one', $params);
    }
}
