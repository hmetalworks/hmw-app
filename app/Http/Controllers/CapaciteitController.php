<?php

namespace App\Http\Controllers;

use App\Models\CapaciteitDag;
use App\Models\CapaciteitMens;
use App\Models\GeslotenDag;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Stap 6b: capaciteit per medewerker per dag (Kantoor en Werkplaats). */
class CapaciteitController extends Controller
{
    /** Uren van één persoon op één dag; leeg = terug naar de standaard. */
    public function dag(Request $request): JsonResponse
    {
        $request->merge(['uren' => str_replace(',', '.', trim((string) $request->input('uren')))]);
        $g = $request->validate([
            'mens' => ['required', 'integer', 'exists:capaciteit_mensen,id'],
            'datum' => ['required', 'date_format:Y-m-d'],
            'uren' => ['nullable', 'numeric', 'min:0', 'max:24'],
        ], ['uren.numeric' => 'Vul een getal in, bijv. 7,7.', 'uren.max' => 'Meer dan 24 uur op een dag kan niet.']);
        $mens = CapaciteitMens::findOrFail($g['mens']);
        $datum = CarbonImmutable::parse($g['datum']);
        $standaard = $mens->standaard($datum->dayOfWeekIso);
        $bestaand = CapaciteitDag::where('capaciteit_mens_id', $mens->id)->whereDate('datum', $datum)->first();

        if ($g['uren'] === null || $g['uren'] === '' || abs((float) $g['uren'] - $standaard) < 0.001) {
            $bestaand?->delete();
            $uren = $standaard;
        } else {
            $uren = round((float) $g['uren'], 2);
            $bestaand ? $bestaand->update(['uren' => $uren])
                : CapaciteitDag::create(['capaciteit_mens_id' => $mens->id, 'datum' => $datum->toDateString(), 'uren' => $uren]);
        }

        return response()->json(['uren' => $uren, 'afwijkend' => abs($uren - $standaard) > 0.001]);
    }

    /** Dag dicht zetten (feestdag, vakantie) of weer open. */
    public function dicht(Request $request): JsonResponse
    {
        $g = $request->validate([
            'datum' => ['required', 'date_format:Y-m-d'],
            'omschrijving' => ['nullable', 'string', 'max:40'],
            'dicht' => ['required', 'boolean'],
        ]);
        $bestaand = GeslotenDag::whereDate('datum', $g['datum'])->first();
        if ($g['dicht']) {
            $bestaand ? $bestaand->update(['omschrijving' => $g['omschrijving'] ?: null])
                : GeslotenDag::create(['datum' => $g['datum'], 'omschrijving' => $g['omschrijving'] ?: null]);
        } else {
            $bestaand?->delete();
        }

        return response()->json(['dicht' => (bool) $g['dicht']]);
    }

    public function store(Request $request): RedirectResponse
    {
        $g = $this->gegevens($request);
        CapaciteitMens::create($g + ['volgorde' => (int) CapaciteitMens::max('volgorde') + 1]);

        return back()->with('melding', "{$g['naam']} toegevoegd aan de capaciteit.")->withFragment('capaciteit');
    }

    public function update(Request $request, CapaciteitMens $mens): RedirectResponse
    {
        $g = $this->gegevens($request);
        if ($g['user_id'] && CapaciteitMens::where('user_id', $g['user_id'])->where('id', '!=', $mens->id)->where('actief', true)->exists()) {
            return back()->withErrors(['user_id' => 'Die inlog hoort al bij iemand anders in de capaciteit.'])->withFragment('capaciteit');
        }
        $mens->update($g);

        return back()->with('melding', "{$mens->naam} bijgewerkt.")->withFragment('capaciteit');
    }

    /** Weghalen uit de capaciteit (blijft bewaard, telt niet meer mee). */
    public function destroy(CapaciteitMens $mens): RedirectResponse
    {
        $mens->update(['actief' => false]);

        return back()->with('melding', "{$mens->naam} uit de capaciteit gehaald.")->withFragment('capaciteit');
    }

    private function gegevens(Request $request): array
    {
        foreach ([1, 2, 3, 4, 5] as $d) {
            $request->merge(["standaard_{$d}" => str_replace(',', '.', trim((string) $request->input("standaard_{$d}", '0')))]);
        }
        $regels = ['naam' => ['required', 'string', 'max:60'], 'soort' => ['required', 'in:vast,zzp'], 'notitie' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer', 'exists:users,id']];
        foreach ([1, 2, 3, 4, 5] as $d) {
            $regels["standaard_{$d}"] = ['required', 'numeric', 'min:0', 'max:24'];
        }

        $g = $request->validate($regels, ['naam.required' => 'Vul een naam in.', 'numeric' => 'Vul een getal in, bijv. 7,7.']);
        $g['user_id'] = $g['user_id'] ?? null;

        return $g;
    }
}
