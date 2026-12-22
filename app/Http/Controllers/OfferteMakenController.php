<?php

namespace App\Http\Controllers;

use App\Enums\OfferteStatus;
use App\Models\Contactpersoon;
use App\Models\Offerte;
use App\Models\Pakket;
use App\Models\Relatie;
use App\Offertes\GroepUitPakket;
use App\Offertes\Nummering;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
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
            'volgendNummer' => DB::transaction(fn () => Nummering::volgende()),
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

        return redirect()->route('offertes.show', $offerte->nummer)
            ->with('melding', "Offerte {$offerte->nummer} aangemaakt.");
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

    public function groepEdit(int $nummer, int $groep): View
    {
        $offerte = $this->bewerkbare($nummer);

        return view('offertes.groep-wijzigen', [
            'offerte' => $offerte,
            'groep' => $offerte->groepen()->with('regels')->findOrFail($groep),
        ]);
    }

    /**
     * Naam, omschrijving (voor de klant) en aantal van een groep. Net als in Gripp schalen de aantallen
     * van de regels mee met het groepsaantal (regels zijn totalen voor de hele groep), tenzij uitgevinkt.
     */
    public function groepUpdate(Request $request, int $nummer, int $groep): RedirectResponse
    {
        $offerte = $this->bewerkbare($nummer);
        $groep = $offerte->groepen()->with('regels')->findOrFail($groep);

        $data = $request->validate([
            'naam' => ['nullable', 'string', 'max:255'],
            'omschrijving' => ['nullable', 'string', 'max:5000'],
            'aantal' => ['required', 'string', 'max:20'],
            'schalen' => ['nullable', 'boolean'],
        ]);
        $nieuw = $this->getal($data['aantal']);
        if ($nieuw === null || $nieuw->isNegativeOrZero()) {
            throw ValidationException::withMessages(['aantal' => 'Vul een aantal groter dan 0 in, bijvoorbeeld 17 of 2,5.']);
        }

        DB::transaction(function () use ($groep, $data, $nieuw) {
            $oud = BigDecimal::of((string) $groep->aantal);
            if (($data['schalen'] ?? false) && ! $oud->isZero() && ! $oud->isEqualTo($nieuw)) {
                foreach ($groep->regels as $regel) {
                    $regel->update(['aantal' => (string) BigDecimal::of((string) $regel->aantal)
                        ->multipliedBy($nieuw)->dividedBy($oud, 12, RoundingMode::HalfUp)]);
                }
            }
            $groep->update([
                'naam' => $data['naam'] ?? null,
                'omschrijving' => isset($data['omschrijving']) ? (trim(str_replace("\r\n", "\n", $data['omschrijving'])) ?: null) : null,
                'aantal' => (string) $nieuw,
            ]);
        });

        return redirect()->route('offertes.show', $offerte->nummer)->with('melding', 'Groep gewijzigd.');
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

    /** "17", "2,5", "1.234,5" → BigDecimal; null als het geen getal is. */
    private function getal(string $tekst): ?BigDecimal
    {
        $tekst = str_replace(' ', '', trim($tekst));
        if (str_contains($tekst, ',')) {
            $tekst = str_replace(['.', ','], ['', '.'], $tekst);
        }

        return is_numeric($tekst) ? BigDecimal::of($tekst) : null;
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
