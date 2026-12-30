<?php

namespace App\Http\Controllers;

use App\Models\CapaciteitMens;
use App\Models\Opdracht;
use App\Models\Planning;
use App\Models\Verdeling;
use App\Planning\Verdeler;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Stap 6c: verdeling per medewerker (Kantoor en Werkplaats; alleen uren, geen bedragen). */
class VerdelingController extends Controller
{
    public function index(Request $request): View
    {
        $maandag = $this->maandag($request->input('week'));

        return view('planning.verdeling', Verdeler::week($maandag) + [
            'maandag' => $maandag,
            'vorige' => Planning::sleutel($maandag->subWeek()),
            'volgende' => Planning::sleutel($maandag->addWeek()),
            'sleutel' => Planning::sleutel($maandag),
        ]);
    }

    public function toewijzen(Request $request): RedirectResponse
    {
        $request->merge(['uren' => str_replace(',', '.', trim((string) $request->input('uren')))]);
        $g = $request->validate([
            'opdracht' => ['required', 'integer', 'exists:opdrachten,id'],
            'mens' => ['required', 'integer', 'exists:capaciteit_mensen,id'],
            'week' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'uren' => ['required', 'numeric', 'gt:0', 'max:200'],
        ], ['uren.*' => 'Vul het aantal uur in, bijv. 6,5.']);
        $opdracht = Opdracht::findOrFail($g['opdracht']);
        abort_if($opdracht->isGereed() || $opdracht->gearchiveerd_op !== null, 422, 'Deze opdracht is afgerond.');
        Verdeler::toewijzen($opdracht, CapaciteitMens::findOrFail($g['mens']), $this->maandag($g['week']), (float) $g['uren']);

        return redirect()->route('verdeling.index', ['week' => $g['week']]);
    }

    /** Uren van een klus bij iemand op één dag (leeg/0 = weg). */
    public function dag(Request $request): JsonResponse
    {
        $request->merge(['uren' => str_replace(',', '.', trim((string) $request->input('uren')))]);
        $g = $request->validate([
            'opdracht' => ['required', 'integer', 'exists:opdrachten,id'],
            'mens' => ['required', 'integer', 'exists:capaciteit_mensen,id'],
            'datum' => ['required', 'date_format:Y-m-d'],
            'uren' => ['nullable', 'numeric', 'min:0', 'max:24'],
        ], ['uren.numeric' => 'Vul een getal in, bijv. 4,5.']);
        Verdeler::zet((int) $g['opdracht'], (int) $g['mens'], $g['datum'], (float) ($g['uren'] ?? 0));

        return response()->json(['uren' => round((float) ($g['uren'] ?? 0), 2)]);
    }

    /** Klus bij iemand weghalen (deze week): de uren gaan terug naar "Nog te verdelen". */
    public function weghalen(Request $request): RedirectResponse
    {
        $g = $request->validate([
            'opdracht' => ['required', 'integer'], 'mens' => ['required', 'integer'], 'week' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);
        $maandag = $this->maandag($g['week']);
        Verdeling::where(['opdracht_id' => $g['opdracht'], 'capaciteit_mens_id' => $g['mens']])
            ->whereBetween('datum', [$maandag->toDateString(), $maandag->addDays(4)->toDateString().' 23:59:59'])->delete();

        return redirect()->route('verdeling.index', ['week' => $g['week']]);
    }

    private function maandag(?string $week): CarbonImmutable
    {
        return preg_match('/^(\d{4})-(\d{2})$/', (string) $week, $m)
            ? CarbonImmutable::now()->setISODate((int) $m[1], (int) $m[2])->startOfDay()
            : CarbonImmutable::today()->startOfWeek(CarbonImmutable::MONDAY);
    }
}
