<?php

namespace App\Enums;

enum EntityType: string
{
    case Phone = 'phone';
    case Account = 'account';
    case Link = 'link';

    public function label(): string
    {
        return match ($this) {
            self::Phone => 'Nomor HP',
            self::Account => 'Nomor rekening',
            self::Link => 'Link',
        };
    }

    /** Human-friendly form of a normalized value, e.g. "628123456789" → "0812-3456-789". */
    public function display(string $value): string
    {
        if ($this !== self::Phone || ! str_starts_with($value, '62')) {
            return $value;
        }

        $local = '0'.substr($value, 2);

        return implode('-', array_filter([substr($local, 0, 4), substr($local, 4, 4), substr($local, 8)]));
    }
}
