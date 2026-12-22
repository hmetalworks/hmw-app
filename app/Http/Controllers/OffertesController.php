<?php

namespace App\Http\Controllers;

use App\Enums\OfferteStatus;
use App\Models\Instelling;
use App\Models\Offerte;
use App\Offertes\Berekening;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Stap 2a: offertes inzien (alle jaren, uit Gripp) – alleen Kantoor, want er staan prijzen in.
 */
class OffertesController extends Controller
{
    public function index(Request $request): View
    {
        $zoek = (string) $request->query('zoek', '');
        $status = OfferteStatus::tryFrom((string) $request->query('status', ''));

        $offertes = Offerte::query()
            ->zoek($zoek)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->with('groepen.regels')
            ->orderByDesc('nummer')
            ->paginate(50)
            ->withQueryString();

        return view('offertes.index', [
            'offertes' => $offertes,
            'zoek' => $zoek,
            'status' => $status,
            'statussen' => OfferteStatus::cases(),
        ]);
    }

    public function show(int $nummer): View
    {
        $offerte = Offerte::where('nummer', $nummer)->with('groepen.regels')->firstOrFail();

        $groepen = $offerte->groepen->values()->map(fn ($groep, $i) => [
            'groep' => $groep,
            'letter' => $groep->letter($i),
            'opbrengst' => $groep->opbrengst(),
        ]);

        return view('offertes.show', [
            'offerte' => $offerte,
            'groepen' => $groepen,
            'totaal' => Berekening::opbrengst($offerte->telbareRegels(), Instelling::kostprijsPerUur(),
                Instelling::doelPerUur(), Instelling::MINIMUM_UREN_VOOR_METER),
            'totalen' => $offerte->totalen(),
            'gelijkAanGripp' => $offerte->gelijkAanGripp(),
            'pakketten' => $offerte->isBewerkbaar()
                ? \App\Models\Pakket::where('gearchiveerd', false)->orderBy('nummer')->get(['nummer', 'naam'])
                : collect(),
            'producten' => $offerte->isBewerkbaar()
                ? \App\Models\Product::where('gearchiveerd', false)->orderBy('naam')->get(['nummer', 'naam'])
                : collect(),
            'eenheden' => \App\Http\Controllers\OfferteRegelsController::eenheden(),
        ]);
    }
}
