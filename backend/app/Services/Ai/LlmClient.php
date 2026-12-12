<?php

namespace App\Services\Ai;

/**
 * Minimal gateway to the LLM, so AiAnalyzer can be tested with a fake
 * (tests must never call the real API — CLAUDE.md §11).
 */
interface LlmClient
{
    /**
     * Send one request and return the model's raw text answer (expected to be JSON).
     *
     * @param  array<string, mixed>  $jsonSchema  schema the answer must follow
     *
     * @throws \Throwable on network errors, timeouts, refusals, or API errors
     */
    public function complete(string $system, string $user, array $jsonSchema): string;
}
