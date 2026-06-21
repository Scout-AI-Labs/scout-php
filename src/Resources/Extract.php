<?php

declare(strict_types=1);

namespace Scout\Resources;

/** Multi-URL structured extraction. */
class Extract extends AbstractResource
{
    /**
     * Extract structured data from one or more URLs. Provide 'objective' or
     * 'output_schema' (JSON Schema) to shape the result.
     *
     * @param array<string,mixed> $params
     * @return mixed
     */
    public function create(array $params)
    {
        return $this->client->request('POST', '/v1/extract', $params);
    }
}
