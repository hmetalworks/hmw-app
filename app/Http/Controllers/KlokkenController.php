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
 * Pauze stopt de klok; Verder start een nieuwe regel op dezelfde opdracht.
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

        $pauze = $lopend ? null : $request->user()->gepauzeerdeKlok();
        if ($pauze && $pauze->opdracht_id === $opdracht->id) {
            return view('klokken.pauze', ['opdracht' => $opdracht, 'klok' => $pauze, 'vandaag' => $this->vandaag($pauze)]);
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
            Klokregel::where('user_id', $request->user()->id)->where('gepauzeerd', true)->update(['gepauzeerd' => false]);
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

    /** Pauze: klok stopt; Verder start een nieuwe regel op dezelfde opdracht (dus geen pauze dubbel eraf). */
    public function pauze(Request $request): RedirectResponse
    {
        $lopend = $request->user()->lopendeKlok();
        if (! $lopend) {
            return redirect()->route('start');
        }
        $lopend->update(['stop' => now(), 'gepauzeerd' => true]);

        return redirect()->route('klokken.opdracht', $lopend->opdracht->nummer);
    }

    /** Vanuit pauze klaar: niet verder, naar het overzicht. */
    public function klaar(Request $request): RedirectResponse
    {
        $pauze = $request->user()->gepauzeerdeKlok();
        if (! $pauze) {
            return redirect()->route('start');
        }
        $pauze->update(['gepauzeerd' => false]);

        return redirect()->route('klokken.gestopt', $pauze);
    }

    public function gestopt(Request $request, Klokregel $klokregel): View
    {
        abort_unless($klokregel->user_id === $request->user()->id && ! $klokregel->isLopend(), 404);

        return view('klokken.gestopt', ['klok' => $klokregel->load('opdracht'), 'vandaag' => $this->vandaag($klokregel)]);
    }

    /** Netto minuten van deze persoon op deze opdracht op de dag van de klokregel (na pauzes meerdere regels). */
    private function vandaag(Klokregel $klok): int
    {
        return Klokregel::where('user_id', $klok->user_id)->where('opdracht_id', $klok->opdracht_id)
            ->whereBetween('start', [$klok->start->copy()->startOfDay(), $klok->start->copy()->endOfDay()])
            ->get()->sum(fn (Klokregel $k) => $k->minuten());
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
