<?php

namespace App\Http\Controllers;

use App\Models\Klokcorrectie;
use App\Models\Klokregel;
use App\Models\Opdracht;
use App\Models\User;
use App\Uren\Dagcontrole;
use App\Uren\Tijdcontrole;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Stap 5: uren controleren (Iwan, werkplaats-pc; ook Kantoor). Geen bedragen. */
class UrenController extends Controller
{
    public function index(Request $request): View
    {
        $dag = $request->filled('dag') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('dag'))
            ? CarbonImmutable::parse($request->input('dag'))->startOfDay()
            : Dagcontrole::vorigeWerkdag();
        if ($dag->isFuture()) {
            $dag = CarbonImmutable::today();
        }

        $vorige = $dag->subDay();
        while ($vorige->isWeekend()) {
            $vorige = $vorige->subDay();
        }
        $volgende = $dag->addDay();
        while ($volgende->isWeekend()) {
            $volgende = $volgende->addDay();
        }

        return view('uren.index', [
            'dag' => $dag,
            'rijen' => Dagcontrole::voor($dag),
            'norm' => Dagcontrole::werkdagMinuten($dag),
            'vorige' => $vorige,
            // Volgende werkdag ligt in de toekomst (bijv. vrijdag → maandag op zondag)? Dan naar vandaag.
            'volgende' => $dag->isToday() ? null : ($volgende->isFuture() ? CarbonImmutable::today() : $volgende),
        ]);
    }

    /** Stap 5b: één regel aanpassen (tijd, opdracht) of weghalen. */
    public function edit(Klokregel $klokregel): View
    {
        abort_if($klokregel->isVastgelegd(), 403, 'Opdracht '.$klokregel->opdracht->nummer.' is gereed gemeld: de uren liggen vast. Heropen de opdracht om te wijzigen.');
        return view('uren.regel', [
            'klok' => $klokregel->load('opdracht', 'user', 'correcties.user', 'correcties.oudeOpdracht'),
            'medewerker' => $klokregel->user,
            'dag' => CarbonImmutable::parse($klokregel->start->toDateString()),
            'opdrachten' => $this->opdrachtkeuze($klokregel->opdracht_id),
        ]);
    }

    public function update(Request $request, Klokregel $klokregel): RedirectResponse
    {
        abort_if($klokregel->isVastgelegd(), 403, 'Opdracht '.$klokregel->opdracht->nummer.' is gereed gemeld: de uren liggen vast. Heropen de opdracht om te wijzigen.');
        $g = $this->gegevens($request);
        [$start, $stop] = $this->tijden($klokregel->start->toDateString(), $g);
        Tijdcontrole::controleer($klokregel->user_id, $start, $stop, $klokregel->id, 'Pas die eerst aan of haal hem weg.');
        $opdrachtId = (int) $g['opdracht_id'];

        if ($start->equalTo($klokregel->start) && $klokregel->stop?->equalTo($stop) && $opdrachtId === $klokregel->opdracht_id) {
            return $this->terug($klokregel->start, 'Niets gewijzigd.');
        }
        DB::transaction(function () use ($request, $klokregel, $start, $stop, $opdrachtId, $g) {
            Klokcorrectie::create([
                'klokregel_id' => $klokregel->id, 'user_id' => $request->user()->id, 'soort' => 'gewijzigd',
                'oud_start' => $klokregel->start, 'oud_stop' => $klokregel->stop, 'nieuw_start' => $start, 'nieuw_stop' => $stop,
                'oud_opdracht_id' => $klokregel->opdracht_id, 'nieuw_opdracht_id' => $opdrachtId, 'reden' => $g['reden'] ?? null,
            ]);
            $klokregel->update(['start' => $start, 'stop' => $stop, 'opdracht_id' => $opdrachtId, 'gepauzeerd' => false]);
        });

        return $this->terug($start, 'Aangepast: '.$klokregel->user->name.', '.$start->format('H:i').'–'.$stop->format('H:i').'.');
    }

    public function destroy(Request $request, Klokregel $klokregel): RedirectResponse
    {
        abort_if($klokregel->isVastgelegd(), 403, 'Opdracht '.$klokregel->opdracht->nummer.' is gereed gemeld: de uren liggen vast. Heropen de opdracht om te wijzigen.');
        $reden = trim((string) $request->input('reden_weg')) ?: null;
        DB::transaction(function () use ($request, $klokregel, $reden) {
            Klokcorrectie::create([
                'klokregel_id' => $klokregel->id, 'user_id' => $request->user()->id, 'soort' => 'verwijderd',
                'oud_start' => $klokregel->start, 'oud_stop' => $klokregel->stop, 'nieuw_start' => $klokregel->start, 'nieuw_stop' => $klokregel->stop,
                'oud_opdracht_id' => $klokregel->opdracht_id, 'nieuw_opdracht_id' => $klokregel->opdracht_id, 'reden' => mb_substr((string) $reden, 0, 500) ?: null,
            ]);
            $klokregel->delete(); // zacht: blijft bewaard
        });

        return $this->terug($klokregel->start, 'Weggehaald: '.$klokregel->user->name.', '.$klokregel->start->format('H:i').'.');
    }

    /** Regel toevoegen voor een medewerker (bijv. vergeten te klokken). */
    public function create(Request $request): View
    {
        $dag = $this->dagUit($request);

        return view('uren.regel', [
            'klok' => null,
            'medewerker' => User::findOrFail((int) $request->input('medewerker')),
            'dag' => $dag,
            'opdrachten' => $this->opdrachtkeuze(null),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $alleenUren = $request->input('invoer') === 'uren';
        $g = $this->gegevens($request, $alleenUren) + $request->validate(['medewerker' => ['required', 'integer', 'exists:users,id'], 'dag' => ['required', 'date_format:Y-m-d']]);
        $medewerker = User::findOrFail((int) $g['medewerker']);
        [$start, $stop] = $alleenUren ? $this->tijdenUitUren($medewerker, $g['dag'], $g['uren']) : $this->tijden($g['dag'], $g);
        Tijdcontrole::controleer($medewerker->id, $start, $stop, null, 'Pas die eerst aan of haal hem weg.');

        DB::transaction(function () use ($request, $medewerker, $start, $stop, $g) {
            $klok = Klokregel::create(['user_id' => $medewerker->id, 'opdracht_id' => (int) $g['opdracht_id'], 'start' => $start, 'stop' => $stop]);
            Klokcorrectie::create([
                'klokregel_id' => $klok->id, 'user_id' => $request->user()->id, 'soort' => 'toegevoegd',
                'oud_start' => $start, 'oud_stop' => $stop, 'nieuw_start' => $start, 'nieuw_stop' => $stop,
                'oud_opdracht_id' => null, 'nieuw_opdracht_id' => $klok->opdracht_id, 'reden' => $g['reden'] ?? null,
            ]);
        });

        return $this->terug($start, 'Toegevoegd: '.$medewerker->name.', '.$start->format('H:i').'–'.$stop->format('H:i').'.');
    }

    private function gegevens(Request $request, bool $alleenUren = false): array
    {
        if ($alleenUren) {
            $request->merge(['uren' => str_replace(',', '.', (string) $request->input('uren'))]);
        }

        return $request->validate([
            'start' => [$alleenUren ? 'nullable' : 'required', 'date_format:H:i'],
            'stop' => [$alleenUren ? 'nullable' : 'required', 'date_format:H:i'],
            'uren' => [$alleenUren ? 'required' : 'nullable', 'numeric', 'min:0.1', 'max:12'],
            'opdracht_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('opdrachten', 'id')->whereNull('gereed_op')],
            'reden' => ['nullable', 'string', 'max:500'],
        ], ['stop.required' => 'Vul in hoe laat hij gestopt is.', 'uren.required' => 'Vul het aantal uren in.',
            'opdracht_id.exists' => 'Deze opdracht is gereed gemeld; de uren liggen vast.'],
            ['start' => 'van', 'stop' => 'tot', 'opdracht_id' => 'opdracht', 'uren' => 'uren']);
    }

    /**
     * Alleen uren ingevuld: plaats ze achter de laatste regel van die dag (of vanaf 07:30) en reken de
     * eindtijd zo uit dat er na de pauzes precies dat aantal uren overblijft.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function tijdenUitUren(User $medewerker, string $dag, string $uren): array
    {
        $nodig = (int) round((float) $uren * 60);
        $start = Carbon::parse($dag.' '.config('klokken.begin', '07:30'));
        $laatste = Klokregel::where('user_id', $medewerker->id)->whereNotNull('stop')
            ->whereBetween('start', [Carbon::parse($dag)->startOfDay(), Carbon::parse($dag)->endOfDay()])->max('stop');
        if ($laatste && Carbon::parse($laatste) > $start) {
            $start = Carbon::parse($laatste);
        }
        $stop = $start->copy()->addMinutes($nodig);
        while (\App\Klokken\Pauzes::gewerkt($start, $stop) < $nodig) {
            $stop->addMinute();
        }
        if (! $stop->isSameDay($start)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['uren' => 'Past niet meer in deze dag (vanaf '.$start->format('H:i').'). Vul van–tot in.']);
        }

        return [$start, $stop];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function tijden(string $dag, array $g): array
    {
        return [Carbon::parse($dag.' '.$g['start']), Carbon::parse($dag.' '.$g['stop'])];
    }

    private function terug(\DateTimeInterface $dag, string $melding): RedirectResponse
    {
        return redirect()->route('uren.index', ['dag' => $dag->format('Y-m-d')])->with('melding', $melding);
    }

    private function dagUit(Request $request): CarbonImmutable
    {
        $dag = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('dag')) ? CarbonImmutable::parse($request->input('dag')) : CarbonImmutable::today();

        return $dag->isFuture() ? CarbonImmutable::today() : $dag;
    }

    /** Open opdrachten (nieuwste eerst), plus de huidige als die al afgerond is. */
    private function opdrachtkeuze(?int $huidig): \Illuminate\Support\Collection
    {
        return Opdracht::whereNull('gearchiveerd_op')->whereNull('gereed_op')->when($huidig, fn ($q) => $q->orWhere('id', $huidig))
            ->orderByDesc('nummer')->get(['id', 'nummer', 'onderwerp', 'relatie_naam']);
    }
}
