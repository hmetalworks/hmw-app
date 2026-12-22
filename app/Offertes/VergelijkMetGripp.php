<?php

namespace App\Offertes;

use App\Models\Offerte;

/**
 * Rekent elke offerte na en vergelijkt met de totalen die Gripp gaf (tot op de cent).
 */
final class VergelijkMetGripp
{
    /**
     * @return array{gelijk: int, zonder_gripp: int, afwijkend: list<array{nummer: int, onderwerp: string, app_excl: int, gripp_excl: int, app_incl: int, gripp_incl: ?int}>}
     */
    public static function alles(): array
    {
        $uitkomst = ['gelijk' => 0, 'zonder_gripp' => 0, 'afwijkend' => []];

        Offerte::query()->with('groepen.regels')->orderBy('nummer')->chunk(100, function ($offertes) use (&$uitkomst) {
            foreach ($offertes as $offerte) {
                $gelijk = $offerte->gelijkAanGripp();
                if ($gelijk === null) {
                    $uitkomst['zonder_gripp']++;
                } elseif ($gelijk) {
                    $uitkomst['gelijk']++;
                } else {
                    $t = $offerte->totalen(metOpties: true);
                    $uitkomst['afwijkend'][] = [
                        'nummer' => $offerte->nummer,
                        'onderwerp' => $offerte->onderwerp,
                        'app_excl' => $t['excl'],
                        'gripp_excl' => $offerte->gripp_totaal_excl_cent,
                        'app_incl' => $t['incl'],
                        'gripp_incl' => $offerte->gripp_totaal_incl_cent,
                    ];
                }
            }
        });

        return $uitkomst;
    }
}
