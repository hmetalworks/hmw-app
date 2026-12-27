<?php

namespace App\Planning;

use App\Enums\FacturerenOp;
use App\Enums\Rol;
use App\Models\Opdracht;
use App\Models\Planning;
use App\Models\User;
use App\Offertes\Berekening;
use App\Uren\Dagcontrole;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Stap 6a: planning per werkweek (spec 01). Klussen gesorteerd op leverdatum (te laat bovenaan, zonder
 * leverdatum onderaan); per week benodigd tegenover beschikbaar. Alleen uren, nergens bedragen.
 */
class Weekplanning
{
    public const AANTAL_WEKEN = 5;

    /** Inzoomen (Stefan, 27-12-2026): 1, 2 of 5 weken in de tabel; de weekkaarten tonen er altijd 5. */
    public const ZOOM = [1, 2, 5];

    /** @return list<CarbonImmutable> maandagen */
    public static function weken(CarbonImmutable $vanaf): array
    {
        $maandag = $vanaf->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();

        return array_map(fn ($i) => $maandag->addWeeks($i), range(0, self::AANTAL_WEKEN - 1));
    }

    /** Open opdrachten (niet gearchiveerd, niet gereed gemeld) met hun uren. */
    public static function klussen(): Collection
    {
        $vandaag = CarbonImmutable::today();

        return Opdracht::whereNull('gearchiveerd_op')->whereNull('gereed_op')
            ->with('groepen.regels', 'planningen', 'medewerkers')
            ->get()
            ->sortBy(fn (Opdracht $o) => match (true) {
                $o->leverdatum === null => '2|9999-12-31|'.$o->nummer,
                $o->leverdatum < $vandaag => '0|'.$o->leverdatum->toDateString().'|'.$o->nummer,
                default => '1|'.$o->leverdatum->toDateString().'|'.$o->nummer,
            })->values()
            ->map(fn (Opdracht $o) => [
                'opdracht' => $o,
                'te_laat' => $o->leverdatum !== null && $o->leverdatum < $vandaag,
                'calc' => $o->factureren_op === FacturerenOp::Nacalculatie ? null : (float) Berekening::uren($o->telbareRegels()),
                'gepland' => (float) $o->planningen->sum('uren'),
                'geklokt' => $o->geklokteMinuten() / 60,
                'per_week' => $o->planningen->mapWithKeys(fn (Planning $p) => [sprintf('%04d-%02d', $p->jaar, $p->week) => (float) $p->uren])->all(),
                'leverweek' => $o->leverdatum ? Planning::sleutel($o->leverdatum) : null,
                'montageweek' => $o->montage_datum ? Planning::sleutel($o->montage_datum) : null,
            ]);
    }

    /**
     * Drie blokken (Stefan, 27-12-2026), zodat een klus met een late leverdatum die al gemaakt wordt niet wegzakt:
     * - nu: gepland in een van de getoonde weken;
     * - inplannen: nog niet volledig gepland (gepland < calc, of nacalculatie zonder planning);
     * - anders: volledig gepland, maar in andere weken (ingeklapt).
     * Binnen elk blok de volgorde van klussen(): te laat, leverdatum, zonder leverdatum.
     *
     * @param  list<CarbonImmutable>  $zichtbaar
     * @return array{nu: Collection, inplannen: Collection, anders: Collection}
     */
    public static function blokken(Collection $klussen, array $zichtbaar): array
    {
        $sleutels = array_map(fn ($m) => Planning::sleutel($m), $zichtbaar);
        $blokken = ['nu' => collect(), 'inplannen' => collect(), 'anders' => collect()];
        foreach ($klussen as $k) {
            $nu = collect($sleutels)->contains(fn ($s) => ($k['per_week'][$s] ?? 0) > 0);
            $volledig = $k['calc'] === null ? $k['gepland'] > 0 : $k['gepland'] >= $k['calc'] - 0.05 && $k['gepland'] > 0;
            $blokken[$nu ? 'nu' : ($volledig ? 'anders' : 'inplannen')]->push($k);
        }

        return $blokken;
    }

    /**
     * Beschikbare uren per week. Tot de capaciteit per medewerker er is (6b): de werkdag (ma–do 7,7, vr 5,7)
     * voor elke actieve medewerker.
     *
     * @param  list<CarbonImmutable>  $weken
     * @return array<string, float>
     */
    public static function beschikbaar(array $weken): array
    {
        $mensen = User::where('actief', true)->where('rol', Rol::Medewerker)->count();
        $uit = [];
        foreach ($weken as $maandag) {
            $minuten = 0;
            for ($d = 0; $d < 5; $d++) {
                $minuten += Dagcontrole::werkdagMinuten($maandag->addDays($d));
            }
            $uit[Planning::sleutel($maandag)] = round($mensen * $minuten / 60, 1);
        }

        return $uit;
    }

    /**
     * Benodigd per week: de geplande uren van open opdrachten.
     *
     * @param  list<CarbonImmutable>  $weken
     * @return array<string, float>
     */
    public static function benodigd(array $weken): array
    {
        $uit = array_fill_keys(array_map(fn ($m) => Planning::sleutel($m), $weken), 0.0);
        Planning::whereHas('opdracht', fn ($q) => $q->whereNull('gearchiveerd_op')->whereNull('gereed_op'))
            ->get()->each(function (Planning $p) use (&$uit) {
                $k = sprintf('%04d-%02d', $p->jaar, $p->week);
                if (array_key_exists($k, $uit)) {
                    $uit[$k] += (float) $p->uren;
                }
            });

        return $uit;
    }

    /** Rustig onder 75%, Goed bezet 75–95%, Vol vanaf 95%. */
    public static function bezetting(float $benodigd, float $beschikbaar): array
    {
        if ($beschikbaar <= 0) {
            return ['label' => 'Geen mensen', 'kleur' => 'dicht', 'procent' => 0];
        }
        $p = $benodigd / $beschikbaar * 100;

        return ['procent' => (int) round($p)] + match (true) {
            $p >= 95 => ['label' => 'Vol', 'kleur' => 'vol'],
            $p >= 75 => ['label' => 'Goed bezet', 'kleur' => 'bezet'],
            default => ['label' => 'Rustig', 'kleur' => 'rustig'],
        };
    }
}
