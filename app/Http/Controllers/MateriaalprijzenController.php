<?php

namespace App\Http\Controllers;

use App\Materiaal\Prijsoverzicht;
use App\Models\Instelling;
use App\Models\Logregel;
use App\Models\Materiaalprijs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Stap 2e: materiaalprijzen opzoeken (zoals Prijsoverzicht.xlsx). Inlezen = de Excel uploaden; alles wordt vervangen.
 */
class MateriaalprijzenController extends Controller
{
    public function index(): View
    {
        $prijzen = Materiaalprijs::orderBy('id')->get();
        $platen = $prijzen->where('soort', 'plaat')
            ->sortBy([['dikte_mm', 'asc'], ['prijs', 'asc']])
            ->groupBy(fn ($p) => Materiaalprijs::dikteTekst($p->dikte_mm));
        $profielen = $prijzen->where('soort', 'profiel')->groupBy(fn ($p) => $p->groep ?: 'Overig');

        return view('materiaalprijzen.index', [
            'tabs' => ['plaat' => ['naam' => 'Platen', 'eenheid' => '€ / kg', 'groepen' => $platen],
                'profiel' => ['naam' => 'Profielen', 'eenheid' => '€ / m', 'groepen' => $profielen]],
            'materialen' => $prijzen->pluck('materiaal')->unique()->sortBy(fn ($m) => [$m === 'Overig', $m])->values(),
            'aantal' => $prijzen->count(),
            'bijgewerkt' => Instelling::tekst('materiaalprijzen_bijgewerkt'),
            'ingelezen' => Instelling::tekst('materiaalprijzen_ingelezen'),
        ]);
    }

    public function inlezen(Request $request): RedirectResponse
    {
        $request->validate(['bestand' => ['required', 'file', 'max:5120']],
            ['bestand.required' => 'Kies Prijsoverzicht.xlsx.', 'bestand.max' => 'Het bestand is te groot (max. 5 MB).']);
        $bestand = $request->file('bestand');
        if (strtolower($bestand->getClientOriginalExtension()) !== 'xlsx') {
            return back()->withErrors(['bestand' => 'Kies een Excel-bestand (.xlsx).']);
        }

        try {
            $gelezen = Prijsoverzicht::lees($bestand->getRealPath());
        } catch (\Throwable $e) {
            return back()->withErrors(['bestand' => 'Niet ingelezen: '.$e->getMessage()]);
        }
        if (! $gelezen['rijen']) {
            return back()->withErrors(['bestand' => 'Niet ingelezen: geen prijzen gevonden in de Excel.']);
        }

        DB::transaction(function () use ($gelezen) {
            Materiaalprijs::query()->delete();
            $nu = now();
            foreach (array_chunk($gelezen['rijen'], 200) as $stuk) {
                Materiaalprijs::insert(array_map(fn ($r) => $r + ['created_at' => $nu, 'updated_at' => $nu], $stuk));
            }
        });
        Instelling::zet('materiaalprijzen_bijgewerkt', $gelezen['bijgewerkt'] ?? '');
        Instelling::zet('materiaalprijzen_ingelezen', now()->format('d-m-Y H:i').' door '.$request->user()->name);
        $aantal = count($gelezen['rijen']);
        Logregel::schrijf('materiaalprijzen ingelezen', "Prijsoverzicht.xlsx ingelezen: {$aantal} prijzen.");

        return redirect()->route('materiaalprijzen.index')->with('melding', "{$aantal} materiaalprijzen ingelezen.");
    }
}
