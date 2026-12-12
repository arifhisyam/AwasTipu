<?php

namespace App\Enums;

/** Where a check's risk assessment came from. */
enum CheckSource: string
{
    case Database = 'database';
    case Ai = 'ai';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Database => 'Database laporan terverifikasi',
            self::Ai => 'Analisis AI',
            self::Both => 'Database laporan terverifikasi dan analisis AI',
        };
    }
}
