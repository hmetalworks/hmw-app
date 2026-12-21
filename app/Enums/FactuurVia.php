<?php

namespace App\Enums;

enum FactuurVia: string
{
    case Post = 'post';
    case Email = 'email';

    public function label(): string
    {
        return match ($this) {
            self::Post => 'Per post',
            self::Email => 'Per e-mail',
        };
    }
}
