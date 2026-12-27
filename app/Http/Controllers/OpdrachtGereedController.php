<?php

namespace App\Http\Controllers;

use App\Models\Klokregel;
use App\Models\Opdracht;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Stap 5c: Gereed melden (afmelden). De geklokte uren zijn daarmee goedgekeurd en liggen vast:
 * niet meer wijzigen in Mijn uren of Uren controleren, niet meer klokken. Heropenen kan.
 */
class OpdrachtGereedController extends Controller
{
    public function gereed(Request $request, int $nummer): RedirectResponse
    {
        $opdracht = Opdracht::where('nummer', $nummer)->firstOrFail();
        $lopend = Klokregel::lopend()->where('opdracht_id', $opdracht->id)->with('user')->first();
        if ($lopend) {
            return back()->withErrors(['gereed' => 'De klok van '.$lopend->user->name.' loopt nog op deze opdracht (sinds '.$lopend->start->format('d-m H:i').'). Laat hem stoppen of vul de stop in bij Uren controleren.']);
        }
        if ($opdracht->gereed_op === null) {
            $opdracht->forceFill(['gereed_op' => now(), 'gereed_door' => $request->user()->id])->save();
        }

        return back()->with('melding', 'Opdracht '.$opdracht->nummer.' is gereed gemeld. De uren zijn goedgekeurd en liggen vast.');
    }

    public function heropenen(int $nummer): RedirectResponse
    {
        $opdracht = Opdracht::where('nummer', $nummer)->firstOrFail();
        $opdracht->forceFill(['gereed_op' => null, 'gereed_door' => null])->save();

        return back()->with('melding', 'Opdracht '.$opdracht->nummer.' is weer open. Er kan weer op geklokt worden en de uren zijn te wijzigen.');
    }
}
