<?php

namespace App\Uren;

use App\Enums\Rol;
use App\Models\Klokregel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Stap 5a: uren controleren (spec 05). Per medewerker de klokregels van één dag, met signalen:
 * klok niet gestopt, minder of meer uren dan de werkdag. "Niet ingepland" komt met de planning (stap 6).
 */
class Dagcontrole
{
    /** Marge voordat "te weinig/te veel" een signaal geeft (minuten). */
    public const MARGE_MINUTEN = 15;

    /** Werkdag in minuten (CLAUDE.md: ma–do 7,7 u, vr 5,7 u; weekend 0). */
    public static function werkdagMinuten(CarbonImmutable $dag): int
    {
        return match ($dag->isoWeekday()) {
            1, 2, 3, 4 => 462,
            5 => 342,
            default => 0,
        };
    }

    /** Vorige werkdag (Iwan controleert elke ochtend de vorige werkdag). */
    public static function vorigeWerkdag(?CarbonImmutable $vanaf = null): CarbonImmutable
    {
        $dag = ($vanaf ?? CarbonImmutable::today())->subDay();
        while ($dag->isWeekend()) {
            $dag = $dag->subDay();
        }

        return $dag;
    }

    /**
     * @return Collection<int, array{user: User, regels: Collection, minuten: int, waterjet: int, signalen: list<string>}>
     */
    public static function voor(CarbonImmutable $dag): Collection
    {
        $regels = Klokregel::with('opdracht', 'user', 'waterjet', 'fotos', 'correcties.user', 'correcties.oudeOpdracht')
            ->where('start', '>=', $dag->startOfDay())->where('start', '<=', $dag->endOfDay())
            ->orderBy('start')->get()->groupBy('user_id');

        // Ook actieve medewerkers zonder uren (vrij, ziek of vergeten te klokken).
        $mensen = User::where('actief', true)->where('rol', Rol::Medewerker)->get()
            ->merge(User::whereIn('id', $regels->keys())->get())->unique('id')->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);

        $norm = self::werkdagMinuten($dag);

        return $mensen->values()->map(function (User $user) use ($regels, $norm, $dag) {
            $eigen = $regels->get($user->id, collect());
            $vandaag = $dag->isToday();
            // Een vergeten klok telt niet mee in het totaal (anders staat er 24 uur); eerst corrigeren.
            $minuten = $eigen->reject(fn (Klokregel $k) => $k->isLopend() && ! $vandaag)->sum(fn (Klokregel $k) => $k->minuten());
            $signalen = [];
            foreach ($eigen as $k) {
                if ($k->isLopend() && ! $vandaag) {
                    $signalen[] = 'Klok niet gestopt';
                } elseif (! $k->isLopend() && ! $k->stop->isSameDay($k->start)) {
                    $signalen[] = 'Klok liep door tot '.$k->stop->locale('nl')->isoFormat('dd D-M H:mm');
                }
            }
            // Bij een klok die niet (op tijd) gestopt is, zeggen de uren nog niets: eerst die corrigeren.
            if ($signalen) {
                // geen urensignaal
            } elseif ($eigen->isEmpty()) {
                if ($norm > 0 && ! $vandaag) {
                    $signalen[] = 'Niet geklokt';
                }
            } elseif (! $vandaag && $norm > 0 && $minuten < $norm - self::MARGE_MINUTEN) {
                $signalen[] = 'Minder dan de werkdag';
            } elseif ($minuten > $norm + self::MARGE_MINUTEN) {
                $signalen[] = $norm > 0 ? 'Meer dan de werkdag' : 'Geklokt in het weekend';
            }

            return [
                'user' => $user,
                'regels' => $eigen,
                'minuten' => $minuten,
                'waterjet' => (int) $eigen->sum(fn (Klokregel $k) => $k->waterjetMinuten()),
                'signalen' => array_values(array_unique($signalen)),
            ];
        });
    }
}
