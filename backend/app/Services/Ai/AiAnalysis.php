<?php

namespace App\Services\Ai;

use App\Enums\RiskLevel;
use InvalidArgumentException;

/** Validated AI output. Anything that does not pass validation is rejected. */
final readonly class AiAnalysis
{
    private const MAX_ITEMS = 6;

    private const MAX_ITEM_LENGTH = 200;

    private const MAX_EXPLANATION_LENGTH = 1200;

    /**
     * @param  list<string>  $signals
     * @param  list<string>  $advice
     */
    public function __construct(
        public RiskLevel $level,
        public array $signals,
        public string $explanation,
        public array $advice,
    ) {}

    /**
     * JSON schema sent to the model (structured outputs).
     *
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        $stringList = ['type' => 'array', 'items' => ['type' => 'string']];

        return [
            'type' => 'object',
            'properties' => [
                'risk_level' => ['type' => 'string', 'enum' => ['low', 'medium', 'high']],
                'signals' => $stringList,
                'explanation' => ['type' => 'string'],
                'advice' => $stringList,
            ],
            'required' => ['risk_level', 'signals', 'explanation', 'advice'],
            'additionalProperties' => false,
        ];
    }

    /** Parse and validate the model's raw JSON answer. */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true);

        if (! is_array($data)) {
            throw new InvalidArgumentException('AI answer is not valid JSON.');
        }

        return self::fromArray($data);
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $level = is_string($data['risk_level'] ?? null) ? RiskLevel::tryFrom($data['risk_level']) : null;
        if ($level === null) {
            throw new InvalidArgumentException('AI answer has an invalid risk_level.');
        }

        $explanation = is_string($data['explanation'] ?? null) ? trim($data['explanation']) : '';
        if ($explanation === '') {
            throw new InvalidArgumentException('AI answer has no explanation.');
        }

        $advice = self::stringList($data['advice'] ?? null, 'advice');
        if ($advice === []) {
            throw new InvalidArgumentException('AI answer has no advice.');
        }

        return new self(
            $level,
            self::stringList($data['signals'] ?? null, 'signals'),
            mb_strimwidth($explanation, 0, self::MAX_EXPLANATION_LENGTH, '…'),
            $advice,
        );
    }

    /** @return array{risk_level: string, signals: list<string>, explanation: string, advice: list<string>} */
    public function toArray(): array
    {
        return [
            'risk_level' => $this->level->value,
            'signals' => $this->signals,
            'explanation' => $this->explanation,
            'advice' => $this->advice,
        ];
    }

    /** @return list<string> */
    private static function stringList(mixed $value, string $field): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw new InvalidArgumentException("AI answer field '$field' must be a list.");
        }

        $items = [];
        foreach ($value as $item) {
            if (! is_string($item)) {
                throw new InvalidArgumentException("AI answer field '$field' must contain only text.");
            }
            $item = trim($item);
            if ($item !== '') {
                $items[] = mb_strimwidth($item, 0, self::MAX_ITEM_LENGTH, '…');
            }
        }

        return array_slice(array_values(array_unique($items)), 0, self::MAX_ITEMS);
    }
}
