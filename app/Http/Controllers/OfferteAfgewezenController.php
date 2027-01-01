<?php

namespace App\Http\Controllers;

use App\Enums\OfferteStatus;
use App\Models\Offerte;
use App\Models\Opdracht;
use Illuminate\Http\RedirectResponse;

/** Offerte afgewezen zetten (klant gaat niet door), of dat terugdraaien naar Verzonden. Alleen Kantoor. */
class OfferteAfgewezenController extends Controller
{
    public function afwijzen(int $nummer): RedirectResponse
    {
        $offerte = Offerte::where('nummer', $nummer)->firstOrFail();
        abort_if(Opdracht::where('offerte_id', $offerte->id)->exists(), 422, 'Van deze offerte is al een opdracht gemaakt.');
        $offerte->update(['status' => OfferteStatus::Afgewezen]);

        return back()->with('melding', 'Offerte '.$offerte->nummer.' staat op afgewezen.');
    }

    public function terugzetten(int $nummer): RedirectResponse
    {
        $offerte = Offerte::where('nummer', $nummer)->firstOrFail();
        if ($offerte->status === OfferteStatus::Afgewezen) {
            $offerte->update(['status' => OfferteStatus::Verzonden]);
        }

        return back()->with('melding', 'Offerte '.$offerte->nummer.' staat weer op verzonden.');
    }
}
