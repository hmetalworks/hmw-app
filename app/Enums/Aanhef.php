<?php

namespace App\Enums;

enum Aanhef: string
{
    case Heer = 'dhr';
    case Mevrouw = 'mevr';
    case HeerMevrouw = 'dhr_mevr';

    public function label(): string
    {
        return match ($this) {
            self::Heer => 'De heer',
            self::Mevrouw => 'Mevrouw',
            self::HeerMevrouw => 'De heer/mevrouw',
        };
    }
}
