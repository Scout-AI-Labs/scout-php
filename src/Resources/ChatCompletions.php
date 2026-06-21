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

    /**
     * Stream a chat completion as OpenAI-style chunks. $onChunk receives each
     * decoded chunk; read token text from $chunk['choices'][0]['delta']['content'].
     *
     * @param array<string,mixed> $params
     */
    public function stream(array $params, callable $onChunk): void
    {
        $body = array_merge($params, ['stream' => true]);
        $this->client->stream('POST', '/v1/chat/completions', $body, static function (array $evt) use ($onChunk) {
            if ($evt['data'] === '[DONE]') {
                return;
            }
            $onChunk(json_decode($evt['data'], true));
        });
    }
}
