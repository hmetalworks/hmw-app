<?php

namespace App\Http\Controllers;

use App\Enums\OfferteStatus;
use App\Models\Offerte;
use App\Offertes\Concept;
use App\Offertes\InhoudOpslaan;
use App\Offertes\Nummering;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stap 2b.3: de inhoud van een offerte (groepen en regels) opslaan, zoals Gripp: "Bewerken" → vrij aanpassen
 * (alles rekent live mee in de browser) → "Opslaan" bewaart alles in één keer, "Annuleren" laat alles zoals het was.
 * Alleen offertes uit de app; Gripp-offertes zijn alleen-lezen.
 */
class OfferteInhoudController extends Controller
{
    public function update(Request $request, int $nummer): JsonResponse
    {
        $offerte = Offerte::where('nummer', $nummer)->with('groepen.regels')->firstOrFail();
        abort_unless($offerte->isBewerkbaar(), 403, 'Offertes uit Gripp kun je niet wijzigen.');

        $opslaan = new InhoudOpslaan($request->validate(InhoudOpslaan::REGELS),
            $offerte->groepen->keyBy('id'), $offerte->groepen->flatMap->regels->keyBy('id'));
        DB::transaction(fn () => $opslaan->bewaar($offerte));

        return response()->json(['ok' => true, 'url' => route('offertes.show', $offerte->nummer)]);
    }

    /** Stap 2b.7: concept opslaan. Pas nu krijgt de offerte een nummer en bestaat hij. */
    public function concept(Request $request, string $token): JsonResponse
    {
        $concept = Concept::haal($token);
        $opslaan = InhoudOpslaan::voorConcept($request->validate(InhoudOpslaan::REGELS), Concept::alsOfferte($concept));

        $offerte = DB::transaction(function () use ($concept, $opslaan) {
            $offerte = Offerte::create($concept['kop'] + ['nummer' => Nummering::volgende(), 'status' => OfferteStatus::Concept]);
            $opslaan->bewaar($offerte);

            return $offerte;
        });
        Concept::vergeet($token);
        session()->flash('melding', "Offerte {$offerte->nummer} aangemaakt.");

        return response()->json(['ok' => true, 'nummer' => $offerte->nummer, 'url' => route('offertes.show', $offerte->nummer)]);
    }
}
