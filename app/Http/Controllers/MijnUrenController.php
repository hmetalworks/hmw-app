<?php

namespace App\Http\Controllers;

use App\Models\Klokcorrectie;
use App\Models\Klokregel;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Stap 4a: Mijn uren. De medewerker ziet zijn geklokte tijd van de laatste 7 dagen en mag die wijzigen
 * als hij denkt dat het niet klopt. Elke wijziging wordt bewaard met de oude tijd.
 */
class MijnUrenController extends Controller
{
    public function index(Request $request): View
    {
        $regels = Klokregel::where('user_id', $request->user()->id)->where('start', '>=', Klokregel::wijzigenVanaf())
            ->with('opdracht', 'correcties', 'waterjet', 'fotos')->orderByDesc('start')->get();

        return view('klokken.mijn-uren', ['dagen' => $regels->groupBy(fn (Klokregel $k) => $k->start->toDateString())]);
    }

    public function edit(Request $request, Klokregel $klokregel): View
    {
        abort_unless($klokregel->magWijzigenDoor($request->user()), 403, 'Deze tijd kun je niet meer wijzigen. Vraag het aan Iwan.');

        return view('klokken.wijzigen', ['klok' => $klokregel->load('opdracht', 'correcties.user', 'correcties.oudeOpdracht')]);
    }

    public function update(Request $request, Klokregel $klokregel): RedirectResponse
    {
        abort_unless($klokregel->magWijzigenDoor($request->user()), 403, 'Deze tijd kun je niet meer wijzigen. Vraag het aan Iwan.');
        $gegevens = $request->validate([
            'start' => ['required', 'date_format:H:i'],
            'stop' => ['required', 'date_format:H:i'],
            'reden' => ['nullable', 'string', 'max:500'],
        ], [], ['start' => 'van', 'stop' => 'tot']);

        $dag = $klokregel->start->toDateString();
        $start = Carbon::parse($dag.' '.$gegevens['start']);
        $stop = Carbon::parse($dag.' '.$gegevens['stop']);

        \App\Uren\Tijdcontrole::controleer($klokregel->user_id, $start, $stop, $klokregel->id);
        if ($start->equalTo($klokregel->start) && $stop->equalTo($klokregel->stop)) {
            return redirect()->route('klokken.mijn')->with('melding', 'Niets gewijzigd.');
        }

        DB::transaction(function () use ($request, $klokregel, $start, $stop, $gegevens) {
            Klokcorrectie::create([
                'klokregel_id' => $klokregel->id, 'user_id' => $request->user()->id,
                'oud_start' => $klokregel->start, 'oud_stop' => $klokregel->stop,
                'oud_opdracht_id' => $klokregel->opdracht_id, 'nieuw_opdracht_id' => $klokregel->opdracht_id,
                'nieuw_start' => $start, 'nieuw_stop' => $stop, 'reden' => $gegevens['reden'] ?? null,
            ]);
            $klokregel->update(['start' => $start, 'stop' => $stop]);
        });

        return redirect()->route('klokken.mijn')->with('melding', 'Tijd aangepast.');
    }
}
