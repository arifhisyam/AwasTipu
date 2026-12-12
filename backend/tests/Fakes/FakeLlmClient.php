<?php

namespace Tests\Fakes;

use App\Services\Ai\LlmClient;
use Closure;
use Throwable;

/** Test double for the AI: returns a canned answer or throws, and records every call. */
class FakeLlmClient implements LlmClient
{
    /** @var list<array{system: string, user: string, schema: array}> */
    public array $calls = [];

    public function __construct(private string|Throwable|Closure $answer) {}

    public function complete(string $system, string $user, array $jsonSchema): string
    {
        $this->calls[] = ['system' => $system, 'user' => $user, 'schema' => $jsonSchema];

        if ($this->answer instanceof Closure) {
            return ($this->answer)($system, $user);
        }

        if ($this->answer instanceof Throwable) {
            throw $this->answer;
        }

        return $this->answer;
    }
}
