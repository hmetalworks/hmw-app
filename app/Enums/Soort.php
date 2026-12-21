<?php

namespace App\Enums;

enum Soort: string
{
    case Vast = 'vast';
    case Zzp = 'zzp';

    public function label(): string
    {
        return match ($this) {
            self::Vast => 'Vast',
            self::Zzp => "Zzp'er",
        };
    }
}
