<?php

namespace App\Enums;

/** Hoe een opdracht gefactureerd wordt (specificatie 03). */
enum FacturerenOp: string
{
    case Vast = 'vast';
    case Nacalculatie = 'nacalculatie';
    case Delen = 'delen';

    public function label(): string
    {
        return match ($this) {
            self::Vast => 'Vaste prijs',
            self::Nacalculatie => 'Nacalculatie',
            self::Delen => 'In delen',
        };
    }
}
