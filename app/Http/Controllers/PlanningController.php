<?php

namespace App\Http\Controllers;

use App\Models\Opdracht;
use App\Models\Planning;
use App\Planning\Weekplanning;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Stap 6a: planning per werkweek (Kantoor en Werkplaats; alleen uren, geen bedragen). */
class PlanningController extends Controller
{
    public function index(Request $request): View
    {
        $vanaf = preg_match('/^(\d{4})-(\d{2})$/', (string) $request->input('vanaf'), $m)
            ? CarbonImmutable::now()->setISODate((int) $m[1], (int) $m[2])
            : CarbonImmutable::today();
        $weken = Weekplanning::weken($vanaf);
        $zoom = in_array((int) $request->input('zoom'), Weekplanning::ZOOM, true) ? (int) $request->input('zoom') : 2;
        $zichtbaar = array_slice($weken, 0, $zoom);

        return view('planning.index', [
            'weken' => $weken,
            'zichtbaar' => $zichtbaar,
            'zoom' => $zoom,
            'blokken' => Weekplanning::blokken(Weekplanning::klussen(), $zichtbaar),
            // Capaciteit (6b): twee weken vanaf de eerste getoonde week, zoals in het ontwerp.
            'capWeken' => array_slice($weken, 0, 2),
            'inlogs' => \App\Models\User::orderBy('name')->get(['id', 'name']),
            'rooster' => \App\Planning\Capaciteit::rooster(array_slice($weken, 0, 2)),
            'beschikbaar' => Weekplanning::beschikbaar($weken),
            'benodigd' => Weekplanning::benodigd($weken),
            'eerder' => Planning::sleutel($weken[0]->subWeeks($zoom)),
            'later' => Planning::sleutel($weken[0]->addWeeks($zoom)),
            'dezeWeek' => Planning::sleutel(CarbonImmutable::today()),
        ]);
    }

    /** Leverdatum direct in de planning wijzigen (ook bij opdrachten uit Gripp; de app wint dan van Gripp). */
    public function leverdatum(Request $request): JsonResponse
    {
        $g = $request->validate([
            'opdracht' => ['required', 'integer', 'exists:opdrachten,id'],
            'leverdatum' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $opdracht = Opdracht::findOrFail($g['opdracht']);
        $opdracht->update(['leverdatum' => $g['leverdatum'] ?? null, 'leverdatum_in_app' => true]);

        return response()->json([
            'leverdatum' => $opdracht->leverdatum?->format('d-m-Y'),
            'te_laat' => $opdracht->leverdatum !== null && $opdracht->leverdatum->lt(today()),
        ]);
    }

    /** Eén weekcel opslaan (leeg of 0 = weghalen). */
    public function cel(Request $request): JsonResponse
    {
        $request->merge(['uren' => str_replace(',', '.', trim((string) $request->input('uren')))]);
        $g = $request->validate([
            'opdracht' => ['required', 'integer', 'exists:opdrachten,id'],
            'week' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'uren' => ['nullable', 'numeric', 'min:0', 'max:999'],
        ], ['uren.numeric' => 'Vul een getal in, bijv. 7,5.']);
        $opdracht = Opdracht::findOrFail($g['opdracht']);
        abort_if($opdracht->isGereed() || $opdracht->gearchiveerd_op !== null, 422, 'Deze opdracht is afgerond.');
        [$jaar, $week] = array_map('intval', explode('-', $g['week']));
        abort_unless($week >= 1 && $week <= 53, 422);

        $uren = round((float) ($g['uren'] ?? 0), 2);
        $sleutel = ['opdracht_id' => $opdracht->id, 'jaar' => $jaar, 'week' => $week];
        if ($uren <= 0) {
            Planning::where($sleutel)->delete();
        } else {
            Planning::updateOrCreate($sleutel, ['uren' => $uren]);
        }

        return response()->json(['uren' => $uren, 'gepland' => (float) $opdracht->planningen()->sum('uren')]);
    }
}
