<?php

namespace App\Support;

use App\Enums\Rol;
use Illuminate\Console\Command;

class WachtwoordRegels
{
    public static function minimaleLengte(Rol $rol): int
    {
        return $rol === Rol::Kantoor ? 12 : 8;
    }

    /** Vraagt twee keer om het wachtwoord (onzichtbaar). Geeft null bij een fout. */
    public static function vraag(Command $command, Rol $rol): ?string
    {
        $min = self::minimaleLengte($rol);
        $wachtwoord = (string) $command->secret("Wachtwoord (minimaal {$min} tekens, je ziet niet wat je typt)");
        $herhaling = (string) $command->secret('Wachtwoord nog een keer');

        if (mb_strlen($wachtwoord) < $min) {
            $command->error("Wachtwoord is te kort (minimaal {$min} tekens).");

            return null;
        }
        if ($wachtwoord !== $herhaling) {
            $command->error('De twee wachtwoorden zijn niet gelijk.');

            return null;
        }

        return $wachtwoord;
    }
}
