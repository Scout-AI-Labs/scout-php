<?php

declare(strict_types=1);

namespace Scout\Resources;

/** Creates chat completions. */
class ChatCompletions extends AbstractResource
{
    /**
     * Create a chat completion. Pass ['messages' => [...]]; set
     * ['web_search' => true] to ground the answer in live results.
     *
     * @param array<string,mixed> $params
     * @return mixed
     */
    public function create(array $params)
    {
        return $this->client->request('POST', '/v1/chat/completions', $params);
    }
}
