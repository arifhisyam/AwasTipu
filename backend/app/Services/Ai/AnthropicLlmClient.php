<?php

namespace App\Services\Ai;

use Anthropic\Client;
use GuzzleHttp\Client as GuzzleClient;
use Psr\Http\Client\ClientInterface;
use RuntimeException;

/** LlmClient backed by the official Anthropic PHP SDK (Claude). */
class AnthropicLlmClient implements LlmClient
{
    private ?Client $client = null;

    public function __construct(
        #[\SensitiveParameter] private readonly string $apiKey,
        private readonly string $model,
        private readonly string $effort,
        private readonly float $timeout,
        private readonly int $maxRetries,
        private readonly ?ClientInterface $http = null, // injectable for tests
    ) {}

    public function complete(string $system, string $user, array $jsonSchema): string
    {
        $message = $this->client()->beta->messages->create(
            model: $this->model,
            maxTokens: 4000,
            system: $system,
            messages: [['role' => 'user', 'content' => $user]],
            outputConfig: [
                'effort' => $this->effort,
                'format' => ['type' => 'json_schema', 'schema' => $jsonSchema],
            ],
            // If the model declines for policy reasons, let the server retry on its default fallback model.
            fallbacks: 'default',
            betas: ['server-side-fallback-2026-07-01'],
        );

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('AI declined to analyze the message.');
        }

        if ($message->stopReason === 'max_tokens') {
            throw new RuntimeException('AI answer was cut off (max_tokens).');
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                return $block->text;
            }
        }

        throw new RuntimeException('AI returned no text block.');
    }

    private function client(): Client
    {
        // The SDK doesn't enforce a timeout itself; it is set on the HTTP client.
        return $this->client ??= new Client(
            apiKey: $this->apiKey,
            requestOptions: [
                'transporter' => $this->http ?? new GuzzleClient(['timeout' => $this->timeout, 'connect_timeout' => 5]),
                'maxRetries' => $this->maxRetries,
            ],
        );
    }
}
