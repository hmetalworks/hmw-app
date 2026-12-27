<?php

namespace App\Http\Controllers;

use App\Klokken\Pauzes;
use App\Models\Klokregel;
use App\Models\Opdracht;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Stap 4a: klokken met de telefoon. QR op de opdrachtbon → /k/{nummer} → Start; daarna Bezig met Stop.
 * Uren op de hele opdracht. Wie op een andere opdracht start, stopt daarmee de klok die nog liep.
 */
class KlokkenController extends Controller
{
    /** QR gescand: start, of bezig als je klok al op deze opdracht loopt. */
    public function opdracht(Request $request, int $nummer): View
    {
        $opdracht = Opdracht::where('nummer', $nummer)->firstOrFail();
        $lopend = $request->user()->lopendeKlok();

        if ($lopend && $lopend->opdracht_id === $opdracht->id) {
            return $this->bezig($lopend);
        }

        return view('klokken.start', ['opdracht' => $opdracht, 'lopend' => $lopend]);
    }

    public function start(Request $request, int $nummer): RedirectResponse
    {
        $opdracht = Opdracht::where('nummer', $nummer)->firstOrFail();
        abort_if($opdracht->gearchiveerd_op !== null, 409, 'Deze opdracht is afgerond.');

        DB::transaction(function () use ($request, $opdracht) {
            $lopend = $request->user()->lopendeKlok();
            if ($lopend && $lopend->opdracht_id === $opdracht->id) {
                return; // dubbel getikt: klok loopt al
            }
            $lopend?->update(['stop' => now()]);
            Klokregel::create(['user_id' => $request->user()->id, 'opdracht_id' => $opdracht->id, 'start' => now()]);
        });

        return redirect()->route('klokken.opdracht', $opdracht->nummer);
    }

    public function stop(Request $request): RedirectResponse
    {
        $lopend = $request->user()->lopendeKlok();
        if (! $lopend) {
            return redirect()->route('start');
        }
        $lopend->update(['stop' => now()]);

        return redirect()->route('klokken.gestopt', $lopend);
    }

    public function gestopt(Request $request, Klokregel $klokregel): View
    {
        abort_unless($klokregel->user_id === $request->user()->id && ! $klokregel->isLopend(), 404);

        return view('klokken.gestopt', ['klok' => $klokregel->load('opdracht')]);
    }

    private function bezig(Klokregel $klok): View
    {
        return view('klokken.bezig', [
            'klok' => $klok,
            'opdracht' => $klok->opdracht,
            // Voor de teller op de telefoon: start en pauzes van vandaag (ms sinds 1970).
            'teller' => [
                'start' => $klok->start->getTimestampMs(),
                'pauzes' => collect(Pauzes::opDag(today()))->map(fn ($p) => [
                    today()->setTimeFromTimeString($p[0])->getTimestampMs(),
                    today()->setTimeFromTimeString($p[1])->getTimestampMs(),
                ])->all(),
                'eerder' => $klok->start->isToday() ? 0 : Pauzes::minuten($klok->start, today()),
            ],
        ]);
    }
}
