<?php

namespace App\Http\Controllers;

use App\Uren\Dagcontrole;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Stap 5: uren controleren (Iwan, werkplaats-pc; ook Kantoor). Geen bedragen. */
class UrenController extends Controller
{
    public function index(Request $request): View
    {
        $dag = $request->filled('dag') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('dag'))
            ? CarbonImmutable::parse($request->input('dag'))->startOfDay()
            : Dagcontrole::vorigeWerkdag();
        if ($dag->isFuture()) {
            $dag = CarbonImmutable::today();
        }

        $vorige = $dag->subDay();
        while ($vorige->isWeekend()) {
            $vorige = $vorige->subDay();
        }
        $volgende = $dag->addDay();
        while ($volgende->isWeekend()) {
            $volgende = $volgende->addDay();
        }

        return view('uren.index', [
            'dag' => $dag,
            'rijen' => Dagcontrole::voor($dag),
            'norm' => Dagcontrole::werkdagMinuten($dag),
            'vorige' => $vorige,
            // Volgende werkdag ligt in de toekomst (bijv. vrijdag → maandag op zondag)? Dan naar vandaag.
            'volgende' => $dag->isToday() ? null : ($volgende->isFuture() ? CarbonImmutable::today() : $volgende),
        ]);
    }
}
