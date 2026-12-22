<?php

namespace App\Http\Controllers;

use App\Enums\OfferteStatus;
use App\Models\Contactpersoon;
use App\Models\Offerte;
use App\Models\Pakket;
use App\Models\Relatie;
use App\Offertes\GroepUitPakket;
use App\Offertes\Nummering;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Stap 2b.1: nieuwe offerte aanmaken en groepen toevoegen vanuit een pakket (alleen Kantoor).
 */
class OfferteMakenController extends Controller
{
    public const BASISPAKKET = 19;

    public function create(): View
    {
        return view('offertes.nieuw', [
            'relaties' => Relatie::where('actief', true)->orderBy('naam')->get(['id', 'naam', 'klantnummer']),
            'volgendNummer' => DB::transaction(fn () => Nummering::volgende()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'relatie' => ['required', 'string', 'max:255'],
            'contactpersoon_id' => ['nullable', 'integer'],
            'onderwerp' => ['required', 'string', 'max:255'],
            'klantreferentie' => ['nullable', 'string', 'max:255'],
            'datum' => ['required', 'date'],
            'geldig_dagen' => ['required', 'integer', 'min:1', 'max:365'],
        ], [], ['relatie' => 'relatie', 'onderwerp' => 'onderwerp']);

        $relatie = $this->zoekRelatie($data['relatie']);
        $contact = isset($data['contactpersoon_id'])
            ? Contactpersoon::where('relatie_id', $relatie->id)->find($data['contactpersoon_id'])
            : null;

        $offerte = DB::transaction(function () use ($data, $relatie, $contact) {
            $offerte = Offerte::create([
                'nummer' => Nummering::volgende(),
                'relatie_id' => $relatie->id,
                'relatie_naam' => $relatie->naam,
                'contactpersoon_id' => $contact?->id,
                'contactpersoon_naam' => $contact?->volledigeNaam(),
                'onderwerp' => $data['onderwerp'],
                'klantreferentie' => $data['klantreferentie'] ?? null,
                'datum' => $data['datum'],
                'geldig_dagen' => $data['geldig_dagen'],
                'status' => OfferteStatus::Concept,
            ]);

            $pakket = Pakket::where('nummer', self::BASISPAKKET)->first();
            if ($pakket) {
                GroepUitPakket::maak($offerte, $pakket, $data['onderwerp']);
            }

            return $offerte;
        });

        return redirect()->route('offertes.show', $offerte->nummer)
            ->with('melding', "Offerte {$offerte->nummer} aangemaakt.");
    }

    public function groepToevoegen(Request $request, int $nummer): RedirectResponse
    {
        $offerte = Offerte::where('nummer', $nummer)->firstOrFail();
        abort_unless($offerte->isBewerkbaar(), 403, 'Offertes uit Gripp kun je niet wijzigen.');

        $data = $request->validate([
            'pakket' => ['required', 'integer'],
            'naam' => ['nullable', 'string', 'max:255'],
        ]);
        $pakket = Pakket::where('nummer', $data['pakket'])->where('gearchiveerd', false)->firstOrFail();

        DB::transaction(fn () => GroepUitPakket::maak($offerte, $pakket, $data['naam'] ?? null));

        return redirect()->route('offertes.show', $offerte->nummer)->with('melding', "Groep met pakket {$pakket->nummer} toegevoegd.");
    }

    /** Contactpersonen van een relatie, voor de keuzelijst op het formulier. */
    public function contactpersonen(Relatie $relatie): JsonResponse
    {
        return response()->json($relatie->contactpersonen()->where('actief', true)->get()
            ->map(fn (Contactpersoon $c) => ['id' => $c->id, 'naam' => $c->volledigeNaam()])
            ->sortBy('naam')->values());
    }

    /** "Naam (1000306)" of alleen de naam. */
    private function zoekRelatie(string $invoer): Relatie
    {
        $invoer = trim($invoer);
        $relatie = preg_match('/\((\d+)\)$/', $invoer, $m)
            ? Relatie::where('klantnummer', (int) $m[1])->first()
            : null;
        $relatie ??= Relatie::where('naam', $invoer)->first();

        if (! $relatie) {
            throw ValidationException::withMessages(['relatie' => 'Kies een relatie uit de lijst.']);
        }

        return $relatie;
    }
}
