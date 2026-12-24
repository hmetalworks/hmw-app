<?php

namespace App\Offertes;

use App\Models\Instelling;
use App\Models\Offerte;
use App\Models\Relatie;

/**
 * Nummers in de app: eigen reeks vanaf 20000, gedeeld door offertes en opdrachten
 * (Gripp-nummers 18xxx blijven zoals ze zijn). Offerte ↔ opdracht houdt hetzelfde nummer;
 * dupliceren of nieuw maken krijgt het volgende nummer.
 * Stap 3: ook de opdrachten meetellen bij het hoogste nummer.
 */
final class Nummering
{
    public const START = 20000;

    /**
     * Volgende offertenummer. Roep aan binnen een databasetransactie.
     * Het laatst uitgegeven nummer wordt apart bewaard, zodat een verwijderd nummer nooit opnieuw wordt uitgegeven.
     */
    public static function volgende(bool $vastleggen = true): int
    {
        $q = Offerte::where('nummer', '>=', self::START);
        $hoogste = ($vastleggen ? $q->lockForUpdate() : $q)->max('nummer');
        $nummer = max((int) $hoogste + 1, self::uitgegeven('laatste_offertenummer', $vastleggen) + 1, self::START);
        if ($vastleggen) {
            self::bewaar('laatste_offertenummer', $nummer);
        }

        return $nummer;
    }

    /** Volgende klantnummer: doornummeren na het hoogste klantnummer (Gripp en app), nooit een verwijderd nummer. */
    public static function volgendKlantnummer(bool $vastleggen = false): int
    {
        $q = Relatie::query();
        if ($vastleggen) {
            $q->lockForUpdate();
        }
        $nummer = max((int) $q->max('klantnummer') + 1, self::uitgegeven('laatste_klantnummer', $vastleggen) + 1, 1000001);
        if ($vastleggen) {
            self::bewaar('laatste_klantnummer', $nummer);
        }

        return $nummer;
    }

    public static function onthoud(int $nummer): void
    {
        if ($nummer > self::uitgegeven('laatste_offertenummer', false)) {
            self::bewaar('laatste_offertenummer', $nummer);
        }
    }

    private static function uitgegeven(string $sleutel, bool $vastleggen = true): int
    {
        $q = Instelling::where('sleutel', $sleutel);

        return (int) ($vastleggen ? $q->lockForUpdate() : $q)->value('waarde');
    }

    private static function bewaar(string $sleutel, int $nummer): void
    {
        Instelling::updateOrCreate(['sleutel' => $sleutel], ['waarde' => (string) $nummer]);
    }
}
