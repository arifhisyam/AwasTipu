<?php

namespace Tests\Unit;

use App\Services\Ai\AiAnalysis;
use App\Services\Ai\AnthropicLlmClient;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Exercises the real SDK request/response handling against a fake HTTP server (no network). */
class AnthropicLlmClientTest extends TestCase
{
    /** @var list<array{request: \Psr\Http\Message\RequestInterface}> */
    private array $history = [];

    private function client(array $responseBody): AnthropicLlmClient
    {
        $stack = HandlerStack::create(new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($responseBody)),
        ]));
        $stack->push(Middleware::history($this->history));

        return new AnthropicLlmClient('test-key', 'claude-opus-5-5', 'low', 5.0, 0, new GuzzleClient(['handler' => $stack]));
    }

    private function message(array $content, string $stopReason = 'end_turn'): array
    {
        return [
            'id' => 'msg_test', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5',
            'content' => $content, 'stop_reason' => $stopReason, 'stop_sequence' => null,
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ];
    }

    public function test_sends_structured_output_request_and_returns_text(): void
    {
        $json = '{"risk_level":"high","signals":[],"explanation":"x","advice":["y"]}';
        $client = $this->client($this->message([
            ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig'],
            ['type' => 'text', 'text' => $json],
        ]));

        $this->assertSame($json, $client->complete('SYSTEM', 'USER', AiAnalysis::schema()));

        $request = $this->history[0]['request'];
        $body = json_decode((string) $request->getBody(), true);

        $this->assertStringEndsWith('/v1/messages', $request->getUri()->getPath());
        $this->assertSame('Bearer test-key', $request->getHeaderLine('Authorization'));
        $this->assertStringContainsString('server-side-fallback-2026-07-01', $request->getHeaderLine('anthropic-beta'));
        $this->assertSame('claude-opus-5-5', $body['model']);
        $this->assertSame('SYSTEM', $body['system']);
        $this->assertSame([['role' => 'user', 'content' => 'USER']], $body['messages']);
        $this->assertSame('low', $body['output_config']['effort']);
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        $this->assertSame(AiAnalysis::schema(), $body['output_config']['format']['schema']);
        $this->assertSame('default', $body['fallbacks']);
    }

    public function test_refusal_throws(): void
    {
        $this->expectException(RuntimeException::class);
        $this->client($this->message([], 'refusal'))->complete('s', 'u', AiAnalysis::schema());
    }

    public function test_truncated_answer_throws(): void
    {
        $this->expectException(RuntimeException::class);
        $this->client($this->message([['type' => 'text', 'text' => '{"risk']], 'max_tokens'))
            ->complete('s', 'u', AiAnalysis::schema());
    }
}
