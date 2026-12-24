<?php

namespace App\Http\Controllers;

use App\Models\Relatie;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Relaties inzien (stap 1 van de relatiepagina). Wijzigen en aanmaken volgen apart. */
class RelatiesController extends Controller
{
    public const FILTERS = ['klant' => 'Klanten', 'leverancier' => 'Leveranciers', 'prospect' => 'Prospects', 'inactief' => 'Niet actief'];

    public function index(Request $request): View
    {
        $zoek = (string) $request->query('zoek', '');
        $filter = array_key_exists($f = (string) $request->query('filter', ''), self::FILTERS) ? $f : null;

        $relaties = Relatie::query()
            ->zoek($zoek)
            ->when($filter === 'inactief', fn ($q) => $q->where('actief', false), fn ($q) => $q->where('actief', true))
            ->when(in_array($filter, ['klant', 'leverancier', 'prospect'], true), fn ($q) => $q->where('is_'.$filter, true))
            ->withCount('offertes')
            ->orderBy('naam')
            ->paginate(50)
            ->withQueryString();

        return view('relaties.index', ['relaties' => $relaties, 'zoek' => $zoek, 'filter' => $filter, 'filters' => self::FILTERS]);
    }

    public function show(Relatie $relatie): View
    {
        return view('relaties.show', [
            'relatie' => $relatie,
            'contactpersonen' => $relatie->contactpersonen()->orderByDesc('actief')->orderBy('voornaam')->orderBy('achternaam')->get(),
            'offertes' => $relatie->offertes()->with('groepen.regels')->orderByDesc('nummer')->limit(100)->get(),
            'aantalOffertes' => $relatie->offertes()->count(),
        ]);
    }
}
