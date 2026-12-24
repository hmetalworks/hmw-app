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
 * Stap 2b: offertes maken en wijzigen (alleen Kantoor). Alleen offertes uit de app; Gripp-offertes zijn alleen-lezen.
 */
class OfferteMakenController extends Controller
{
    public const BASISPAKKET = 19;

    public function create(): View
    {
        return view('offertes.nieuw', [
            'volgendNummer' => Nummering::volgende(false),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $kop = $this->kopUit($request);

        $offerte = DB::transaction(function () use ($kop) {
            $offerte = Offerte::create($kop + [
                'nummer' => Nummering::volgende(),
                'status' => OfferteStatus::Concept,
            ]);

            $pakket = Pakket::where('nummer', self::BASISPAKKET)->first();
            if ($pakket) {
                GroepUitPakket::maak($offerte, $pakket, $kop['onderwerp']);
            }

            return $offerte;
        });

        return redirect()->route('offertes.show', [$offerte->nummer, 'bewerken' => 1])
            ->with('melding', "Offerte {$offerte->nummer} aangemaakt.");
    }

    /**
     * Kopie als nieuwe offerte (ook van een oude Gripp-offerte): nieuw nummer, datum vandaag, status concept,
     * alle groepen, regels, opties en prijzen gelijk. De oude offerte blijft onaangeroerd.
     */
    public function dupliceer(int $nummer): RedirectResponse
    {
        $bron = Offerte::where('nummer', $nummer)->with('groepen.regels')->firstOrFail();

        $kopie = DB::transaction(function () use ($bron) {
            $kopie = Offerte::create($bron->only(['relatie_id', 'relatie_naam', 'contactpersoon_id', 'contactpersoon_naam',
                'onderwerp', 'klantreferentie', 'geldig_dagen', 'omschrijving']) + [
                    'nummer' => Nummering::volgende(),
                    'datum' => now()->toDateString(),
                    'status' => OfferteStatus::Concept,
                ]);
            foreach ($bron->groepen as $groep) {
                $nieuweGroep = $kopie->groepen()->create($groep->only(['volgorde', 'naam', 'omschrijving', 'aantal', 'is_optie', 'pakket_nummer']));
                foreach ($groep->regels as $regel) {
                    $nieuweGroep->regels()->create($regel->only(['volgorde', 'product_id', 'product_nummer', 'product_naam', 'omschrijving',
                        'aantal', 'eenheid', 'verkoopprijs_cent', 'inkoopprijs_cent', 'korting_procent', 'btw_procent']));
                }
            }

            return $kopie;
        });

        return redirect()->route('offertes.show', [$kopie->nummer, 'bewerken' => 1])
            ->with('melding', "Offerte {$kopie->nummer} gemaakt als kopie van {$bron->nummer}. Datum vandaag, status concept.");
    }

    /** Offerte uit de app verwijderen (elke status; nummer wordt niet opnieuw gebruikt). Gripp-offertes nooit. */
    public function destroy(int $nummer): RedirectResponse
    {
        $offerte = Offerte::where('nummer', $nummer)->firstOrFail();
        abort_unless($offerte->isBewerkbaar(), 403, 'Offertes uit Gripp kun je niet verwijderen.');

        $omschrijving = "Offerte {$offerte->nummer} ({$offerte->onderwerp}, {$offerte->relatie_naam}, {$offerte->status->label()}, "
            .\App\Support\Bedrag::tekst($offerte->totalen()['excl']).' excl. btw) verwijderd.';
        DB::transaction(function () use ($offerte, $omschrijving) {
            $offerte->delete(); // groepen en regels gaan mee (cascade)
            \App\Models\Logregel::schrijf('offerte verwijderd', $omschrijving);
        });

        return redirect()->route('offertes.index')->with('melding', "Offerte {$nummer} verwijderd.");
    }

    public function edit(int $nummer): View
    {
        return view('offertes.wijzigen', ['offerte' => $this->bewerkbare($nummer)]);
    }

    public function update(Request $request, int $nummer): RedirectResponse
    {
        $offerte = $this->bewerkbare($nummer);
        $offerte->update($this->kopUit($request));

        return redirect()->route('offertes.show', $offerte->nummer)->with('melding', 'Offerte gewijzigd.');
    }

    /** Contactpersonen van een relatie, voor de keuzelijst op het formulier. */
    public function contactpersonen(Relatie $relatie): JsonResponse
    {
        return response()->json($relatie->contactpersonen()->where('actief', true)->get()
            ->map(fn (Contactpersoon $c) => ['id' => $c->id, 'naam' => $c->volledigeNaam()])
            ->sortBy('naam')->values());
    }

    private function bewerkbare(int $nummer): Offerte
    {
        $offerte = Offerte::where('nummer', $nummer)->firstOrFail();
        abort_unless($offerte->isBewerkbaar(), 403, 'Offertes uit Gripp kun je niet wijzigen.');

        return $offerte;
    }

    /** Kopvelden uit het formulier (nieuw en wijzigen). */
    private function kopUit(Request $request): array
    {
        $data = $request->validate([
            'relatie' => ['required', 'string', 'max:255'],
            'contactpersoon_id' => ['nullable', 'integer'],
            'onderwerp' => ['required', 'string', 'max:255'],
            'klantreferentie' => ['nullable', 'string', 'max:255'],
            'datum' => ['required', 'date'],
            'geldig_dagen' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $relatie = $this->zoekRelatie($data['relatie']);
        $contact = isset($data['contactpersoon_id'])
            ? Contactpersoon::where('relatie_id', $relatie->id)->find($data['contactpersoon_id'])
            : null;

        return [
            'relatie_id' => $relatie->id,
            'relatie_naam' => $relatie->naam,
            'contactpersoon_id' => $contact?->id,
            'contactpersoon_naam' => $contact?->volledigeNaam(),
            'onderwerp' => $data['onderwerp'],
            'klantreferentie' => $data['klantreferentie'] ?? null,
            'datum' => $data['datum'],
            'geldig_dagen' => (int) $data['geldig_dagen'],
        ];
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
