<?php

namespace App\Planning;

use App\Models\CapaciteitMens;
use App\Models\Opdracht;
use App\Models\Planning;
use App\Models\Verdeling;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Stap 6c: verdeling per medewerker per week (spec 01 §4). "Nog te verdelen" = geplande uren van de week min wat al bij
 * iemand staat. Toewijzen zet de uren op de dagen waarop die persoon nog ruimte heeft (montagedag eerst).
 */
class Verdeler
{
    /** Alles voor het scherm van één week. */
    public static function week(CarbonImmutable $maandag): array
    {
        $dagen = Capaciteit::dagen($maandag);
        $sleutel = Planning::sleutel($maandag);
        [$jaar, $week] = array_map('intval', explode('-', $sleutel));
        $rooster = Capaciteit::rooster([$maandag]);
        $verdelingen = self::verdelingen($maandag);

        $gepland = Planning::where(['jaar' => $jaar, 'week' => $week])->where('uren', '>', 0)
            ->whereHas('opdracht', fn ($q) => $q->whereNull('gearchiveerd_op')->whereNull('gereed_op'))
            ->with('opdracht')->get();
        $alle = $gepland->map(function (Planning $p) use ($verdelingen) {
            $verdeeld = round($verdelingen->where('opdracht_id', $p->opdracht_id)->sum('uren'), 2);

            return ['opdracht' => $p->opdracht, 'uren' => round((float) $p->uren - $verdeeld, 2), 'gepland' => (float) $p->uren, 'verdeeld' => $verdeeld];
        })->sortBy(fn ($k) => $k['opdracht']->leverdatum?->toDateString() ?? '9999')->values();
        $teVerdelen = $alle->filter(fn ($k) => $k['uren'] > 0.001)->values();
        // Helemaal verdeeld (of meer dan gepland): blijft zichtbaar, zodat Iwan er nog uren bij kan zetten als een klus uitloopt.
        $verdeeld = $alle->filter(fn ($k) => $k['uren'] <= 0.001)->values();

        $kolommen = $rooster['mensen']->map(function (CapaciteitMens $mens) use ($verdelingen, $rooster, $dagen) {
            $eigen = $verdelingen->where('capaciteit_mens_id', $mens->id);
            $beschikbaar = collect($dagen)->sum(fn ($d) => $rooster['uren'][$mens->id][$d->toDateString()]['uren']);
            $klussen = $eigen->groupBy('opdracht_id')->map(fn ($rijen) => [
                'opdracht' => $rijen->first()->opdracht,
                'dagen' => $rijen->mapWithKeys(fn ($v) => [$v->datum->toDateString() => (float) $v->uren])->all(),
                'uren' => round($rijen->sum('uren'), 2),
            ])->sortBy(fn ($k) => $k['opdracht']->nummer)->values();

            return ['mens' => $mens, 'beschikbaar' => round($beschikbaar, 1), 'ingepland' => round($eigen->sum('uren'), 2),
                'dagcap' => collect($dagen)->mapWithKeys(fn ($d) => [$d->toDateString() => $rooster['uren'][$mens->id][$d->toDateString()]['uren']])->all(),
                'klussen' => $klussen];
        });

        return ['dagen' => $dagen, 'dicht' => $rooster['dicht'], 'teVerdelen' => $teVerdelen, 'verdeeld' => $verdeeld, 'kolommen' => $kolommen];
    }

    /**
     * Uren van een klus aan iemand geven: eerst de montagedag (als die in deze week valt), dan de dagen met nog ruimte;
     * wat niet past komt op de laatste open dag (dan zie je "te veel ingepland").
     */
    public static function toewijzen(Opdracht $opdracht, CapaciteitMens $mens, CarbonImmutable $maandag, float $uren): void
    {
        $rooster = Capaciteit::rooster([$maandag]);
        $open = collect(Capaciteit::dagen($maandag))->reject(fn ($d) => isset($rooster['dicht'][$d->toDateString()]))->values();
        if ($open->isEmpty()) {
            return;
        }
        $bezet = self::verdelingen($maandag)->where('capaciteit_mens_id', $mens->id)
            ->groupBy(fn ($v) => $v->datum->toDateString())->map->sum('uren');
        $bestaand = self::verdelingen($maandag)->where('capaciteit_mens_id', $mens->id)->where('opdracht_id', $opdracht->id)
            ->mapWithKeys(fn ($v) => [$v->datum->toDateString() => (float) $v->uren]);

        $montage = $opdracht->montage_datum?->toDateString();
        $erbij = [];
        $rest = round($uren, 2);
        if ($montage && $open->contains(fn ($d) => $d->toDateString() === $montage)) {
            $erbij[$montage] = $rest;
            $rest = 0;
        }
        foreach ($open as $d) {
            if ($rest <= 0) {
                break;
            }
            $k = $d->toDateString();
            $vrij = max(0, $rooster['uren'][$mens->id][$k]['uren'] - ($bezet[$k] ?? 0));
            $deel = round(min($vrij, $rest), 2);
            if ($deel > 0) {
                $erbij[$k] = ($erbij[$k] ?? 0) + $deel;
                $rest = round($rest - $deel, 2);
            }
        }
        if ($rest > 0) {
            $k = $open->last()->toDateString();
            $erbij[$k] = ($erbij[$k] ?? 0) + $rest;
        }
        foreach ($erbij as $k => $u) {
            self::zet($opdracht->id, $mens->id, $k, ($bestaand[$k] ?? 0) + $u);
        }
    }

    /** Uren op één dag zetten (0 = weghalen). */
    public static function zet(int $opdrachtId, int $mensId, string $datum, float $uren): void
    {
        $rij = Verdeling::where(['opdracht_id' => $opdrachtId, 'capaciteit_mens_id' => $mensId])->whereDate('datum', $datum)->first();
        if ($uren <= 0) {
            $rij?->delete();
        } elseif ($rij) {
            $rij->update(['uren' => round($uren, 2)]);
        } else {
            Verdeling::create(['opdracht_id' => $opdrachtId, 'capaciteit_mens_id' => $mensId, 'datum' => $datum, 'uren' => round($uren, 2)]);
        }
    }

    public static function verdelingen(CarbonImmutable $maandag): Collection
    {
        return Verdeling::whereBetween('datum', [$maandag->toDateString(), $maandag->addDays(4)->toDateString().' 23:59:59'])
            ->whereHas('opdracht', fn ($q) => $q->whereNull('gearchiveerd_op')->whereNull('gereed_op'))
            ->with('opdracht')->get();
    }
}
