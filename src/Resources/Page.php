<?php

declare(strict_types=1);

namespace Scout\Resources;

/** Single-page operations: markdown, html, screenshot, images, extract. */
class Page extends AbstractResource
{
    /** @param array<string,mixed> $params @return mixed */
    public function markdown(array $params)
    {
        return $this->client->request('POST', '/v1/page/markdown', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function html(array $params)
    {
        return $this->client->request('POST', '/v1/page/html', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function screenshot(array $params)
    {
        return $this->client->request('POST', '/v1/page/screenshot', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function images(array $params)
    {
        return $this->client->request('POST', '/v1/page/images', $params);
    }

    /** @param array<string,mixed> $params @return mixed */
    public function extract(array $params)
    {
        return $this->client->request('POST', '/v1/page/extract', $params);
    }
}
