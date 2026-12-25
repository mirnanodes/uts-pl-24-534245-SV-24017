<?php

namespace App\Enums;

enum CleaningLevel: string
{
    case Light = 'light';
    case Medium = 'medium';
    case Heavy = 'heavy';

    public function label(): string
    {
        return match ($this) {
            self::Light => 'Ringan',
            self::Medium => 'Sedang',
            self::Heavy => 'Berat',
        };
    }
}
