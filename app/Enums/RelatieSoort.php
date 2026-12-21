<?php

namespace App\Enums;

enum RelatieSoort: string
{
    case Bedrijf = 'bedrijf';
    case Particulier = 'particulier';

    public function label(): string
    {
        return match ($this) {
            self::Bedrijf => 'Bedrijf',
            self::Particulier => 'Particulier',
        };
    }
}
