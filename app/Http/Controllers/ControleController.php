<?php

namespace App\Http\Controllers;

use App\Gripp\GrippSync;
use App\Models\Pakket;
use App\Offertes\VergelijkMetGripp;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Stap 1.6: basisgegevens naast Gripp leggen (alleen Kantoor, want er staan prijzen in).
 */
class ControleController extends Controller
{
    private const TABELLEN = [
        'grootboekrekeningen' => 'Grootboekrekeningen',
        'producten' => 'Producten',
        'pakketten' => 'Pakketten',
        'pakketregels' => 'Pakketregels',
        'relaties' => 'Relaties',
        'contactpersonen' => 'Contactpersonen',
        'offertes' => 'Offertes',
    ];

    public function index(): View
    {
        $aantallen = collect(self::TABELLEN)->map(fn ($naam, $tabel) => [
            'naam' => $naam,
            'aantal' => DB::table($tabel)->count(),
        ]);

        $status = DB::table('gripp_sync_status')->get()->keyBy('onderdeel');
        $sync = collect(GrippSync::ONDERDELEN)->map(fn ($onderdeel) => [
            'onderdeel' => ucfirst($onderdeel),
            'status' => $status[$onderdeel] ?? null,
        ]);

        $pakketten = Pakket::withCount('regels')->orderBy('nummer')->get();

        $logboek = \App\Models\Logregel::recent();

        return view('controle.index', compact('aantallen', 'sync', 'pakketten', 'logboek'));
    }

    public function pakket(int $nummer): View
    {
        $pakket = Pakket::where('nummer', $nummer)
            ->with(['regels.product.btwTarief', 'regels.product.grootboekrekening', 'regels.eenheid', 'eenheid'])
            ->firstOrFail();

        return view('controle.pakket', compact('pakket'));
    }

    /** Alle offertes narekenen en naast de totalen van Gripp leggen. */
    public function offertes(): View
    {
        return view('controle.offertes', ['uitkomst' => VergelijkMetGripp::alles()]);
    }
}
