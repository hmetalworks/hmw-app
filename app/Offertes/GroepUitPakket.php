<?php

namespace App\Offertes;

use App\Models\Offerte;
use App\Models\Offertegroep;
use App\Models\Pakket;

/**
 * Nieuwe groep in een offerte, als kopie van een pakket (meestal pakket 19).
 * Een kopie: past iemand later het pakket aan, dan verandert deze offerte niet.
 */
final class GroepUitPakket
{
    public static function maak(Offerte $offerte, Pakket $pakket, ?string $naam = null): Offertegroep
    {
        $pakket->loadMissing(['regels.product.btwTarief', 'regels.eenheid']);

        $groep = $offerte->groepen()->create([
            'volgorde' => (int) $offerte->groepen()->max('volgorde') + 1,
            'naam' => $naam,
            'aantal' => '1',
            'pakket_nummer' => $pakket->nummer,
        ]);

        foreach ($pakket->regels as $i => $regel) {
            $groep->regels()->create([
                'volgorde' => $i + 1,
                'product_id' => $regel->product_id,
                'product_nummer' => $regel->product?->nummer,
                'product_naam' => $regel->product?->naam,
                'omschrijving' => $regel->omschrijving,
                'aantal' => (string) $regel->aantal,
                'eenheid' => $regel->eenheid?->naam,
                'verkoopprijs_cent' => $regel->verkoopprijs_cent,
                'inkoopprijs_cent' => $regel->inkoopprijs_cent,
                'korting_procent' => (string) $regel->korting_procent,
                'btw_procent' => $regel->product?->btwTarief?->percentage ?? 21,
            ]);
        }

        return $groep;
    }
}
