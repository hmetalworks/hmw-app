<?php

namespace App\Http\Controllers;

use App\Models\CapaciteitMens;
use App\Models\Planning;
use App\Planning\Capaciteit;
use App\Planning\Verdeler;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Stap 6d: Mijn week (telefoon). Alleen bekijken wat Iwan bij je heeft gezet; plannen gebeurt niet op de telefoon. */
class MijnWeekController extends Controller
{
    public function index(Request $request): View
    {
        $maandag = preg_match('/^(\d{4})-(\d{2})$/', (string) $request->input('week'), $m)
            ? CarbonImmutable::now()->setISODate((int) $m[1], (int) $m[2])->startOfDay()
            : CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY);
        $mens = CapaciteitMens::where('user_id', $request->user()->id)->where('actief', true)->first();

        $dagen = [];
        if ($mens) {
            $rooster = Capaciteit::rooster([$maandag]);
            $mijn = Verdeler::verdelingen($maandag)->where('capaciteit_mens_id', $mens->id);
            foreach (Capaciteit::dagen($maandag) as $d) {
                $k = $d->toDateString();
                $dagen[] = [
                    'dag' => $d,
                    'dicht' => $rooster['dicht'][$k] ?? null,
                    'vrij' => ! isset($rooster['dicht'][$k]) && ($rooster['uren'][$mens->id][$k]['uren'] ?? 0) <= 0,
                    'klussen' => $mijn->filter(fn ($v) => $v->datum->toDateString() === $k)
                        ->sortBy(fn ($v) => $v->opdracht->nummer)->values(),
                ];
            }
        }

        return view('start.mijn-week', [
            'mens' => $mens, 'maandag' => $maandag, 'dagen' => $dagen,
            'vorige' => Planning::sleutel($maandag->subWeek()), 'volgende' => Planning::sleutel($maandag->addWeek()),
        ]);
    }
}
