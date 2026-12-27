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
        // Afgerond of gereed gemeld: geen foutpagina, maar terug naar het scherm met de uitleg.
        if ($opdracht->gearchiveerd_op !== null || $opdracht->isGereed()) {
            return redirect()->route('klokken.opdracht', $opdracht->nummer);
        }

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

    /** Stap 4b: waterjet-tijd invullen (klok loopt door). */
    public function waterjet(Request $request): View|RedirectResponse
    {
        $lopend = $request->user()->lopendeKlok();
        if (! $lopend) {
            return redirect()->route('start');
        }

        // Materiaal en dikte van de vorige keer vandaag staan al klaar.
        $vorige = \App\Models\Waterjettijd::whereHas('klokregel', fn ($q) => $q->where('user_id', $request->user()->id)->where('start', '>=', today()))
            ->whereNotNull('materiaal')->latest('id')->first();

        return view('klokken.waterjet', ['klok' => $lopend, 'opdracht' => $lopend->opdracht, 'vorige' => $vorige,
            'vandaag' => $lopend->waterjet()->latest('id')->get()]);
    }

    public function waterjetOpslaan(Request $request): RedirectResponse
    {
        $lopend = $request->user()->lopendeKlok();
        if (! $lopend) {
            return redirect()->route($request->user()->rol->startRoute())->with('melding', 'Je klok loopt niet meer. Waterjet-tijd niet opgeslagen.');
        }
        $dikte = $request->input('dikte') === 'anders' ? $request->input('dikte_anders') : $request->input('dikte');
        $request->merge(['dikte' => str_replace(',', '.', trim((string) $dikte))]);
        $g = $request->validate([
            'materiaal' => ['required', \Illuminate\Validation\Rule::in(\App\Models\Waterjettijd::MATERIALEN)],
            'dikte' => ['required', 'numeric', 'min:0.1', 'max:300'],
            'minuten' => ['required', 'integer', 'min:1', 'max:600'],
        ], [
            'materiaal.required' => 'Kies het materiaal.', 'materiaal.in' => 'Kies het materiaal.',
            'dikte.required' => 'Kies de dikte.', 'dikte.numeric' => 'Vul de dikte in als getal, bijv. 3 of 1,5.',
            'dikte.min' => 'Vul de dikte in als getal, bijv. 3 of 1,5.', 'dikte.max' => 'Dikker dan 300 mm kan niet.',
            'minuten.min' => 'Vul minstens 1 minuut in.', 'minuten.max' => 'Meer dan 600 minuten kan niet.',
        ]);
        $regel = $lopend->waterjet()->create(['minuten' => (int) $g['minuten'], 'materiaal' => $g['materiaal'], 'dikte_mm' => round((float) $g['dikte'], 1)]);

        return redirect()->route('klokken.opdracht', $lopend->opdracht->nummer)->with('melding', $regel->tekst().' waterjet toegevoegd.');
    }

    /** Stap 4c: opmerking en foto's na stop opslaan. */
    public function opmerking(Request $request, Klokregel $klokregel): RedirectResponse
    {
        abort_unless($klokregel->magOpmerkingDoor($request->user()), 403, 'Bij deze tijd kun je geen opmerking meer zetten.');
        $g = $request->validate([
            'opmerking' => ['nullable', 'string', 'max:2000'],
            'fotos' => ['nullable', 'array', 'max:'.(5 - $klokregel->fotos()->count())],
            'fotos.*' => ['file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:12288'],
        ], [
            'fotos.max' => 'Maximaal 5 foto\'s per keer klokken.',
            'fotos.*.mimes' => 'Alleen foto\'s (jpg, png, heic).',
            'fotos.*.max' => 'Een foto is te groot (maximaal 12 MB).',
            'fotos.*.uploaded' => 'Een foto kon niet worden geüpload. Probeer het opnieuw.',
        ]);

        $klokregel->update(['opmerking' => trim((string) ($g['opmerking'] ?? '')) ?: null]);
        foreach ($request->file('fotos', []) as $bestand) {
            $klokregel->fotos()->create(['pad' => $bestand->store('klokfotos/'.$klokregel->opdracht->nummer, 'local')]);
        }
        $iets = $klokregel->opmerking !== null || $request->hasFile('fotos');

        return redirect()->route($request->user()->rol->startRoute())->with('melding', $iets ? 'Opgeslagen. Stefan en Iwan zien het bij de opdracht.' : 'Gestopt.');
    }

    /** Foto tonen: Kantoor, Werkplaats en de medewerker zelf. */
    public function foto(Request $request, \App\Models\Klokfoto $klokfoto): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->rol, [\App\Enums\Rol::Kantoor, \App\Enums\Rol::Werkplaats], true) || $klokfoto->klokregel->user_id === $user->id, 403);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($klokfoto->pad), 404);

        return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($klokfoto->pad), ['Cache-Control' => 'private, max-age=86400']);
    }

    /** Foto weghalen (alleen de medewerker zelf, binnen 7 dagen). */
    public function fotoWeg(Request $request, \App\Models\Klokfoto $klokfoto): RedirectResponse
    {
        abort_unless($klokfoto->klokregel->magOpmerkingDoor($request->user()), 403);
        $klok = $klokfoto->klokregel;
        $klokfoto->delete();

        return redirect()->route('klokken.gestopt', $klok);
    }

    public function gestopt(Request $request, Klokregel $klokregel): View
    {
        abort_unless($klokregel->user_id === $request->user()->id && ! $klokregel->isLopend(), 404);

        return view('klokken.gestopt', ['klok' => $klokregel->load('opdracht', 'waterjet', 'fotos'), 'vandaag' => $this->vandaag($klokregel),
            'waterjetVandaag' => $this->waterjetVandaag($klokregel)]);
    }

    /** Netto minuten van deze persoon op deze opdracht op de dag van de klokregel (na pauzes meerdere regels). */
    private function vandaag(Klokregel $klok): int
    {
        return Klokregel::where('user_id', $klok->user_id)->where('opdracht_id', $klok->opdracht_id)
            ->whereBetween('start', [$klok->start->copy()->startOfDay(), $klok->start->copy()->endOfDay()])
            ->get()->sum(fn (Klokregel $k) => $k->minuten());
    }

    /** Waterjet-tijd van deze persoon op deze opdracht op de dag van de klokregel. */
    private function waterjetVandaag(Klokregel $klok): \Illuminate\Support\Collection
    {
        return \App\Models\Waterjettijd::whereHas('klokregel', fn ($q) => $q->where('user_id', $klok->user_id)
            ->where('opdracht_id', $klok->opdracht_id)
            ->whereBetween('start', [$klok->start->copy()->startOfDay(), $klok->start->copy()->endOfDay()]))->orderBy('id')->get();
    }

    /** Netto seconden van eerdere, gestopte regels van deze persoon op deze opdracht op de dag van $klok (pauzes eraf). */
    private function eerderVandaagSeconden(Klokregel $klok): int
    {
        return (int) Klokregel::where('user_id', $klok->user_id)->where('opdracht_id', $klok->opdracht_id)->whereKeyNot($klok->id)
            ->whereNotNull('stop')->where('start', '>=', $klok->start->copy()->startOfDay())->where('start', '<', $klok->start)
            ->get()->sum(fn (Klokregel $k) => max(0, (int) $k->start->diffInSeconds($k->stop) - 60 * Pauzes::minuten($k->start, $k->stop)));
    }

    private function bezig(Klokregel $klok): View
    {
        return view('klokken.bezig', [
            'klok' => $klok,
            'waterjetVandaag' => $this->waterjetVandaag($klok),
            'opdracht' => $klok->opdracht,
            // Voor de teller op de telefoon: start en pauzes van vandaag (ms sinds 1970).
            'teller' => [
                'start' => $klok->start->getTimestampMs(),
                'pauzes' => collect(Pauzes::opDag(today()))->map(fn ($p) => [
                    today()->setTimeFromTimeString($p[0])->getTimestampMs(),
                    today()->setTimeFromTimeString($p[1])->getTimestampMs(),
                ])->all(),
                'eerder' => $klok->start->isToday() ? 0 : Pauzes::minuten($klok->start, today()),
                // Na Pauze → Verder telt de teller door: eerdere (gestopte) tijd vandaag op deze opdracht, in seconden.
                'basis' => $this->eerderVandaagSeconden($klok),
            ],
        ]);
    }
}
