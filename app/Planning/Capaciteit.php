<?php

namespace App\Planning;

use App\Models\CapaciteitDag;
use App\Models\CapaciteitMens;
use App\Models\GeslotenDag;
use App\Models\Planning;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Stap 6b: beschikbare uren per medewerker per dag. Uren = afwijking van die dag, anders de eigen standaard van die
 * weekdag; dicht = 0 voor iedereen. Het weektotaal van iedereen samen is "Beschikbaar" in de planning.
 */
class Capaciteit
{
    public static function mensen(): Collection
    {
        return CapaciteitMens::where('actief', true)->orderBy('volgorde')->orderBy('id')->get();
    }

    /** @return list<CarbonImmutable> ma–vr van de week */
    public static function dagen(CarbonImmutable $maandag): array
    {
        return array_map(fn ($i) => $maandag->addDays($i), range(0, 4));
    }

    /**
     * Rooster voor de gegeven weken.
     *
     * @param  list<CarbonImmutable>  $weken  maandagen
     * @return array{mensen: Collection, dicht: array<string, string>, uren: array<int, array<string, array{uren: float, afwijkend: bool}>>, week: array<string, float>}
     */
    public static function rooster(array $weken): array
    {
        $mensen = self::mensen();
        $alle = collect($weken)->flatMap(fn ($m) => self::dagen($m));
        $van = $alle->min()->toDateString();
        $tot = $alle->max()->toDateString().' 23:59:59'; // datumkolom kan met tijd bewaard zijn
        $dicht = GeslotenDag::whereBetween('datum', [$van, $tot])->get()
            ->mapWithKeys(fn ($d) => [$d->datum->toDateString() => $d->omschrijving ?: 'Dicht'])->all();
        $afwijkingen = CapaciteitDag::whereIn('capaciteit_mens_id', $mensen->pluck('id'))->whereBetween('datum', [$van, $tot])->get()
            ->groupBy('capaciteit_mens_id')->map(fn ($r) => $r->mapWithKeys(fn ($d) => [$d->datum->toDateString() => (float) $d->uren]));

        $uren = [];
        $week = [];
        foreach ($weken as $maandag) {
            $week[Planning::sleutel($maandag)] = 0.0;
        }
        foreach ($mensen as $mens) {
            foreach ($alle as $dag) {
                $k = $dag->toDateString();
                $standaard = $mens->standaard($dag->dayOfWeekIso);
                $eigen = $afwijkingen[$mens->id][$k] ?? null;
                $u = isset($dicht[$k]) ? 0.0 : ($eigen ?? $standaard);
                $uren[$mens->id][$k] = ['uren' => $u, 'afwijkend' => ! isset($dicht[$k]) && $eigen !== null && abs($eigen - $standaard) > 0.001];
                $week[Planning::sleutel($dag)] += $u;
            }
        }

        return ['mensen' => $mensen, 'dicht' => $dicht, 'uren' => $uren, 'week' => array_map(fn ($u) => round($u, 1), $week)];
    }

    /** Week volledig dicht (alle vijf werkdagen). */
    public static function weekDicht(CarbonImmutable $maandag, array $dicht): bool
    {
        return collect(self::dagen($maandag))->every(fn ($d) => isset($dicht[$d->toDateString()]));
    }
}
