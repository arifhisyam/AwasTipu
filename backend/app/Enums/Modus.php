<?php

namespace App\Enums;

enum Modus: string
{
    case Hadiah = 'hadiah';
    case Belanja = 'belanja';
    case Investasi = 'investasi';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Hadiah => 'Hadiah / undian palsu',
            self::Belanja => 'Belanja online',
            self::Investasi => 'Investasi bodong',
            self::Lainnya => 'Lainnya',
        };
    }
}
