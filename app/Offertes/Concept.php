<?php

namespace App\Offertes;

use App\Enums\OfferteStatus;
use App\Models\Offerte;
use App\Models\Opdracht;
use App\Models\Offertegroep;
use App\Models\Offerteregel;
use App\Models\Pakket;
use Illuminate\Support\Str;

/**
 * Een nieuwe offerte (of opdracht) die nog niet bestaat: alleen in de sessie, zonder nummer. Pas bij "Opslaan" wordt het een
 * echte offerte met een nummer; "Annuleren" gooit het concept weg en laat niets achter (geen offerte, geen nummer).
 *
 * Inhoud: ['kop' => kopvelden, 'groepen' => [[groepvelden + 'regels' => [[regelvelden], ...]], ...],
 *          'terug' => url bij Annuleren, 'titel' => wat er bovenaan staat]
 */
final class Concept
{
    private const SESSIE = 'offerteconcepten';

    private const MAX = 10;

    private const GROEP = ['naam', 'omschrijving', 'aantal', 'is_optie', 'regels_tonen', 'pakket_nummer'];

    private const REGEL = ['product_id', 'product_nummer', 'product_naam', 'omschrijving', 'aantal', 'eenheid',
        'verkoopprijs_cent', 'inkoopprijs_cent', 'korting_procent', 'btw_procent'];

    public static function bewaar(array $concept): string
    {
        $alle = session(self::SESSIE, []);
        $token = Str::random(24);
        $alle[$token] = $concept;
        session([self::SESSIE => array_slice($alle, -self::MAX, null, true)]);

        return $token;
    }

    public static function haal(string $token): array
    {
        $concept = session(self::SESSIE.'.'.$token);
        abort_if($concept === null, 404, 'Dit concept bestaat niet meer (al opgeslagen of geannuleerd).');

        return $concept;
    }

    public static function vergeet(string $token): void
    {
        session()->forget(self::SESSIE.'.'.$token);
    }

    /** Groep als kopie van een pakket (meestal 19), nog niet in de database. */
    public static function groepUitPakket(Pakket $pakket, ?string $naam): array
    {
        $pakket->loadMissing(['regels.product.btwTarief', 'regels.eenheid']);

        return ['naam' => $naam, 'omschrijving' => null, 'aantal' => '1', 'is_optie' => false, 'regels_tonen' => false, 'pakket_nummer' => $pakket->nummer,
            'regels' => $pakket->regels->map(fn ($r) => [
                'product_id' => $r->product_id, 'product_nummer' => $r->product?->nummer, 'product_naam' => $r->product?->naam,
                'omschrijving' => $r->omschrijving, 'aantal' => (string) $r->aantal, 'eenheid' => $r->eenheid?->naam,
                'verkoopprijs_cent' => $r->verkoopprijs_cent, 'inkoopprijs_cent' => $r->inkoopprijs_cent,
                'korting_procent' => (string) $r->korting_procent, 'btw_procent' => $r->product?->btwTarief?->percentage ?? 21,
            ])->values()->all()];
    }

    /** Alle groepen en regels van een bestaande offerte (ook uit Gripp), met hun eigen prijzen. */
    public static function groepenVan(Offerte|Opdracht $bron): array
    {
        $bron->loadMissing('groepen.regels');

        return $bron->groepen->map(fn (Offertegroep $g) => $g->only(self::GROEP) + [
            'aantal' => (string) $g->aantal,
            'regels' => $g->regels->map(fn (Offerteregel $r) => ['aantal' => (string) $r->aantal, 'korting_procent' => (string) $r->korting_procent]
                + $r->only(self::REGEL))->values()->all(),
        ])->values()->all();
    }

    /**
     * Het concept als offerte in het geheugen, om met hetzelfde scherm te tonen. Groepen en regels krijgen een
     * volgnummer als id (1, 2, 3, ...); bij Opslaan verwijzen die naar de regels van het concept.
     */
    public static function alsOfferte(array $concept): Offerte
    {
        return self::vul(new Offerte($concept['kop'] + ['status' => OfferteStatus::Concept]), $concept);
    }

    /** Stap 3.1: een nieuwe opdracht werkt hetzelfde (nummer pas bij Opslaan). */
    public static function alsOpdracht(array $concept): Opdracht
    {
        return self::vul(new Opdracht($concept['kop']), $concept);
    }

    private static function vul(Offerte|Opdracht $offerte, array $concept): Offerte|Opdracht
    {
        $regelId = 0;
        $groepen = collect($concept['groepen'])->values()->map(function (array $g, int $i) use (&$regelId) {
            $groep = new Offertegroep(collect($g)->only(self::GROEP)->all() + ['volgorde' => $i + 1]);
            $groep->id = $i + 1;
            $groep->setRelation('regels', collect($g['regels'])->values()->map(function (array $r, int $j) use (&$regelId) {
                $regel = new Offerteregel(collect($r)->only(self::REGEL)->all() + ['volgorde' => $j + 1]);
                $regel->id = ++$regelId;

                return $regel;
            }));

            return $groep;
        });
        $offerte->setRelation('groepen', $groepen);

        return $offerte;
    }
}
