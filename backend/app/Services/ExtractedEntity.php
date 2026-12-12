<?php

namespace App\Services;

use App\Enums\EntityType;

/** A phone number, bank account, or link found in a message, already normalized. */
final readonly class ExtractedEntity
{
    public function __construct(
        public EntityType $type,
        public string $value,
        public string $raw,
        public ?string $domain = null,
        public ?string $bankName = null,
    ) {}

    /** @return array{type: string, value: string, raw: string, domain: ?string, bank_name: ?string} */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'value' => $this->value,
            'raw' => $this->raw,
            'domain' => $this->domain,
            'bank_name' => $this->bankName,
        ];
    }
}
