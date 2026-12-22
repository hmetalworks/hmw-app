<?php

namespace App\Offertes;

use App\Models\Offerte;

/**
 * Nummers in de app: eigen reeks vanaf 20000, gedeeld door offertes en opdrachten
 * (Gripp-nummers 18xxx blijven zoals ze zijn). Offerte ↔ opdracht houdt hetzelfde nummer;
 * dupliceren of nieuw maken krijgt het volgende nummer.
 * Stap 3: ook de opdrachten meetellen bij het hoogste nummer.
 */
final class Nummering
{
    public const START = 20000;

    /** Roep aan binnen een databasetransactie. */
    public static function volgende(): int
    {
        $hoogste = Offerte::where('nummer', '>=', self::START)->lockForUpdate()->max('nummer');

        return $hoogste === null ? self::START : (int) $hoogste + 1;
    }
}
