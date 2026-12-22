<?php

namespace App\Enums;

enum OfferteStatus: string
{
    case Concept = 'concept';
    case Verzonden = 'verzonden';
    case Akkoord = 'akkoord';
    case Afgewezen = 'afgewezen';

    public function label(): string
    {
        return match ($this) {
            self::Concept => 'Concept',
            self::Verzonden => 'Verzonden',
            self::Akkoord => 'Akkoord',
            self::Afgewezen => 'Afgewezen',
        };
    }
}
