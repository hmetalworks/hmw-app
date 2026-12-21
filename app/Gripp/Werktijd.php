<?php

namespace App\Gripp;

use Carbon\CarbonInterface;

/**
 * Afspraak: de Gripp-API niet gebruiken tijdens werktijd
 * (ma–do 07:30–16:00, vr 07:30–13:30).
 */
final class Werktijd
{
    public static function is(CarbonInterface $moment): bool
    {
        $moment = $moment->copy()->setTimezone('Europe/Amsterdam');
        $tijd = $moment->format('H:i');

        return match ($moment->dayOfWeekIso) {
            1, 2, 3, 4 => $tijd >= '07:30' && $tijd < '16:00',
            5 => $tijd >= '07:30' && $tijd < '13:30',
            default => false,
        };
    }
}
