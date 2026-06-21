<?php

declare(strict_types=1);

namespace Scout\Resources;

use Scout\Client;

/** OpenAI-compatible chat completions, optionally grounded with web search. */
class Chat extends AbstractResource
{
    /** Creates chat completions. */
    public ChatCompletions $completions;

    public function __construct(Client $client)
    {
        parent::__construct($client);
        $this->completions = new ChatCompletions($client);
    }
}
