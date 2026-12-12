<?php

namespace Tests\Unit;

use App\Enums\RiskLevel;
use App\Services\Ai\AiAnalysis;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AiAnalysisTest extends TestCase
{
    private function valid(array $overrides = []): array
    {
        return [
            'risk_level' => 'high',
            'signals' => ['nada mendesak'],
            'explanation' => 'Pesan ini mencurigakan.',
            'advice' => ['Jangan transfer'],
            ...$overrides,
        ];
    }

    public function test_parses_valid_answer(): void
    {
        $analysis = AiAnalysis::fromJson(json_encode($this->valid()));

        $this->assertSame(RiskLevel::High, $analysis->level);
        $this->assertSame(['nada mendesak'], $analysis->signals);
        $this->assertSame($this->valid(), $analysis->toArray());
    }

    public function test_trims_dedupes_and_limits_lists(): void
    {
        $analysis = AiAnalysis::fromArray($this->valid([
            'signals' => ['  a ', 'a', '', 'b', 'c', 'd', 'e', 'f', 'g'],
            'advice' => [str_repeat('x', 500)],
        ]));

        $this->assertSame(['a', 'b', 'c', 'd', 'e', 'f'], $analysis->signals);
        $this->assertSame(200, mb_strlen($analysis->advice[0]));
    }

    public function test_empty_signals_are_allowed(): void
    {
        $this->assertSame([], AiAnalysis::fromArray($this->valid(['signals' => []]))->signals);
    }

    public static function invalidProvider(): array
    {
        return [
            'not json' => ['tidak ada json'],
            'json scalar' => ['123'],
            'bad level' => [json_encode(['risk_level' => 'kritis', 'signals' => [], 'explanation' => 'x', 'advice' => ['y']])],
            'missing level' => [json_encode(['signals' => [], 'explanation' => 'x', 'advice' => ['y']])],
            'empty explanation' => [json_encode(['risk_level' => 'low', 'signals' => [], 'explanation' => '', 'advice' => ['y']])],
            'no advice' => [json_encode(['risk_level' => 'low', 'signals' => [], 'explanation' => 'x', 'advice' => []])],
            'advice not list' => [json_encode(['risk_level' => 'low', 'signals' => [], 'explanation' => 'x', 'advice' => ['a' => 'b']])],
            'signals with object' => [json_encode(['risk_level' => 'low', 'signals' => [['x' => 1]], 'explanation' => 'x', 'advice' => ['y']])],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidProvider')]
    public function test_rejects_invalid_answers(string $json): void
    {
        $this->expectException(InvalidArgumentException::class);
        AiAnalysis::fromJson($json);
    }
}
