<?php

namespace App\Http\Controllers;

use App\Enums\FacturerenOp;
use App\Enums\OfferteStatus;
use App\Enums\Rol;
use App\Models\Instelling;
use App\Models\Logregel;
use App\Models\Offerte;
use App\Models\Opdracht;
use App\Models\Pakket;
use App\Models\User;
use App\Offertes\Berekening;
use App\Offertes\Concept;
use App\Offertes\InhoudOpslaan;
use App\Offertes\Nummering;
use App\Opdrachten\OpdrachtbonPdf;
use App\Support\Bedrag;
use App\Support\RelatieKeuze;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Stap 3.1: opdrachten aanmaken en calculeren, precies zoals een offerte (zelfde groepen, regels en rekenwerk).
 * Nummer: zelfde reeks als offertes (vanaf 20000), pas bij Opslaan. Voorlopig alleen Kantoor (werkplaats: stap 3.3).
 */
class OpdrachtenController extends Controller
{
    public function index(Request $request): View
    {
        $zoek = (string) $request->query('zoek', '');
        $tab = array_key_exists((string) $request->query('tab'), Opdracht::TABBLADEN) ? $request->query('tab') : 'lopend';
        $aantallen = collect(Opdracht::TABBLADEN)->map(fn ($naam, $t) => Opdracht::query()->zoek($zoek)->tabblad($t)->count())->all();

        return view('opdrachten.index', [
            'opdrachten' => Opdracht::query()->zoek($zoek)->tabblad($tab)->with('groepen.regels')->orderByDesc('nummer')->paginate(50)->withQueryString(),
            'zoek' => $zoek, 'tab' => $tab, 'aantallen' => $aantallen,
            'prijzen' => $this->isKantoor($request),
        ]);
    }

    public function create(): View
    {
        return view('opdrachten.nieuw', [
            'volgendNummer' => Nummering::volgende(false),
            'mensen' => $this->mensen(),
            'standaardMensen' => $this->mensen()->where('rol', Rol::Werkplaats)->pluck('id')->all(),
        ]);
    }

    /** Nog geen opdracht en geen nummer: eerst een concept met pakket 19. */
    public function store(Request $request): RedirectResponse
    {
        [$kop, $medewerkers] = $this->kopUit($request);
        $pakket = Pakket::where('nummer', OfferteMakenController::BASISPAKKET)->first();
        if (! $this->isKantoor($request)) {
            return $this->werkplaatsMaakt($kop, $medewerkers, $pakket);
        }
        $token = Concept::bewaar([
            'kop' => $kop + ['datum' => now()->toDateString()],
            'medewerkers' => $medewerkers,
            'groepen' => $pakket ? [Concept::groepUitPakket($pakket, $kop['onderwerp'])] : [],
            'terug' => route('opdrachten.index'),
            'titel' => 'Nieuwe opdracht',
        ]);

        return redirect()->route('opdrachten.concept', $token);
    }

    /**
     * Offerte akkoord → opdracht: kop en alle groepen en regels mee, behalve de opties. Eerst een concept; bij Opslaan
     * wordt de offerte "akkoord". Een offerte uit de app geeft zijn nummer door (offerte 20012 → opdracht 20012);
     * een oude Gripp-offerte krijgt het volgende nummer (Gripp zelf blijft onaangeroerd). Eén opdracht per offerte.
     */
    public function uitOfferte(int $nummer): RedirectResponse
    {
        $offerte = Offerte::where('nummer', $nummer)->with('groepen.regels')->firstOrFail();
        if ($bestaand = Opdracht::where('offerte_id', $offerte->id)->first()) {
            return redirect()->route('opdrachten.show', $bestaand->nummer)->with('melding', "Van deze offerte is al opdracht {$bestaand->nummer} gemaakt.");
        }
        $groepen = array_values(array_filter(Concept::groepenVan($offerte), fn (array $g) => ! $g['is_optie']));
        $token = Concept::bewaar([
            'kop' => $offerte->only(['relatie_id', 'relatie_naam', 'contactpersoon_id', 'contactpersoon_naam', 'onderwerp',
                'klantreferentie', 'omschrijving']) + ['offerte_id' => $offerte->id, 'datum' => now()->toDateString(), 'factureren_op' => FacturerenOp::Vast->value],
            'nummer' => $offerte->isBewerkbaar() ? $offerte->nummer : null,
            'medewerkers' => $this->mensen()->where('rol', Rol::Werkplaats)->pluck('id')->all(),
            'groepen' => $groepen,
            'terug' => route('offertes.show', $offerte->nummer),
            'titel' => "Opdracht uit offerte {$offerte->nummer}",
        ]);

        return redirect()->route('opdrachten.concept', $token);
    }

    /** Stap 3.3: opdrachtbon als PDF, zonder prijzen, om te printen. */
    public function bon(int $nummer): Response
    {
        $opdracht = Opdracht::where('nummer', $nummer)->firstOrFail();

        return response(OpdrachtbonPdf::maak($opdracht), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.OpdrachtbonPdf::bestandsnaam($opdracht).'"',
        ]);
    }

    public function show(Request $request, int $nummer): View
    {
        if (! $this->isKantoor($request)) {
            return view('opdrachten.werkplaats', ['opdracht' => Opdracht::where('nummer', $nummer)
                ->with('groepen.regels', 'medewerkers', 'contactpersoon')->firstOrFail()]);
        }

        return $this->scherm(Opdracht::where('nummer', $nummer)->with('groepen.regels', 'medewerkers', 'offerte')->firstOrFail());
    }

    public function concept(string $token): View
    {
        $concept = Concept::haal($token);
        $opdracht = Concept::alsOpdracht($concept);
        $opdracht->setRelation('medewerkers', User::whereIn('id', $concept['medewerkers'] ?? [])->orderBy('name')->get());

        return $this->scherm($opdracht, [
            'token' => $token,
            'titel' => $concept['titel'],
            'opslaan' => route('opdrachten.concept.opslaan', $token),
            'annuleren' => route('opdrachten.concept.annuleren', $token),
        ]);
    }

    /** Concept opslaan: pas nu een nummer. */
    public function conceptOpslaan(Request $request, string $token): JsonResponse
    {
        $concept = Concept::haal($token);
        $opslaan = InhoudOpslaan::voorConcept($request->validate(InhoudOpslaan::REGELS), Concept::alsOpdracht($concept));

        $opdracht = DB::transaction(function () use ($concept, $opslaan) {
            $offerte = isset($concept['kop']['offerte_id']) ? Offerte::lockForUpdate()->find($concept['kop']['offerte_id']) : null;
            abort_if($offerte && Opdracht::where('offerte_id', $offerte->id)->exists(), 409, 'Van deze offerte is al een opdracht gemaakt.');
            $opdracht = Opdracht::create($concept['kop'] + ['nummer' => $concept['nummer'] ?? Nummering::volgende()]);
            if ($offerte?->isBewerkbaar()) {
                $offerte->update(['status' => OfferteStatus::Akkoord]);
            }
            $opdracht->medewerkers()->sync($concept['medewerkers'] ?? []);
            $opslaan->bewaar($opdracht);

            return $opdracht;
        });
        Concept::vergeet($token);
        session()->flash('melding', "Opdracht {$opdracht->nummer} aangemaakt.");

        return response()->json(['ok' => true, 'nummer' => $opdracht->nummer, 'url' => route('opdrachten.show', $opdracht->nummer)]);
    }

    public function conceptAnnuleren(string $token): RedirectResponse
    {
        $terug = Concept::haal($token)['terug'];
        Concept::vergeet($token);

        return redirect($terug);
    }

    /** Groepen en regels opslaan (Bewerken → Opslaan), zoals bij offertes. */
    public function inhoud(Request $request, int $nummer): JsonResponse
    {
        $opdracht = $this->bewerkbare($nummer)->load('groepen.regels');
        $opslaan = new InhoudOpslaan($request->validate(InhoudOpslaan::REGELS),
            $opdracht->groepen->keyBy('id'), $opdracht->groepen->flatMap->regels->keyBy('id'));
        DB::transaction(fn () => $opslaan->bewaar($opdracht));

        return response()->json(['ok' => true, 'url' => route('opdrachten.show', $opdracht->nummer)]);
    }

    public function edit(int $nummer): View
    {
        $opdracht = $this->bewerkbare($nummer)->load('medewerkers');

        return view('opdrachten.wijzigen', ['opdracht' => $opdracht, 'mensen' => $this->mensen($opdracht),
            'standaardMensen' => $opdracht->medewerkers->pluck('id')->all()]);
    }

    public function update(Request $request, int $nummer): RedirectResponse
    {
        $opdracht = $this->bewerkbare($nummer);
        [$kop, $medewerkers] = $this->kopUit($request);
        DB::transaction(function () use ($opdracht, $kop, $medewerkers) {
            $opdracht->update($kop);
            $opdracht->medewerkers()->sync($medewerkers);
        });

        return redirect()->route('opdrachten.show', $opdracht->nummer)->with('melding', 'Opdracht gewijzigd.');
    }

    /** Opdracht uit de app verwijderen; het nummer wordt niet opnieuw gebruikt. (Geklokte uren: stap 4 bewaart ze.) */
    public function destroy(int $nummer): RedirectResponse
    {
        $opdracht = $this->bewerkbare($nummer)->load('groepen.regels');
        $omschrijving = "Opdracht {$opdracht->nummer} ({$opdracht->onderwerp}, {$opdracht->relatie_naam}, "
            .Bedrag::tekst($opdracht->totalen()['excl']).' excl. btw) verwijderd.';
        DB::transaction(function () use ($opdracht, $omschrijving) {
            $opdracht->delete();
            Logregel::schrijf('opdracht verwijderd', $omschrijving);
        });

        return redirect()->route('opdrachten.index')->with('melding', "Opdracht {$nummer} verwijderd.");
    }

    private function scherm(Opdracht $opdracht, ?array $concept = null): View
    {
        $groepen = $opdracht->groepen->values()->map(fn ($groep, $i) => [
            'groep' => $groep, 'letter' => $groep->letter($i), 'opbrengst' => $groep->opbrengst(),
        ]);

        return view('opdrachten.show', [
            'opdracht' => $opdracht,
            'concept' => $concept,
            'groepen' => $groepen,
            'totaal' => Berekening::opbrengst($opdracht->telbareRegels(), Instelling::kostprijsPerUur(),
                Instelling::doelPerUur(), Instelling::MINIMUM_UREN_VOOR_METER),
            'totalen' => $opdracht->totalen(),
            'bewerkbaar' => $opdracht->isBewerkbaar() ? OffertesController::bewerkgegevens() : null,
        ]);
    }

    private function isKantoor(Request $request): bool
    {
        return $request->user()->rol === Rol::Kantoor;
    }

    /**
     * De werkplaats maakt een opdracht meteen aan (geen calculatiescherm met prijzen): nummer en pakket 19 direct,
     * met de prijzen uit het pakket; kantoor calculeert hem daarna.
     */
    private function werkplaatsMaakt(array $kop, array $medewerkers, ?Pakket $pakket): RedirectResponse
    {
        $opdracht = DB::transaction(function () use ($kop, $medewerkers, $pakket) {
            $opdracht = Opdracht::create($kop + ['datum' => now()->toDateString(), 'nummer' => Nummering::volgende()]);
            $opdracht->medewerkers()->sync($medewerkers);
            if ($pakket) {
                $g = Concept::groepUitPakket($pakket, $kop['onderwerp']);
                $groep = $opdracht->groepen()->create(['volgorde' => 1, 'naam' => $g['naam'], 'aantal' => '1', 'pakket_nummer' => $g['pakket_nummer']]);
                foreach ($g['regels'] as $i => $r) {
                    $groep->regels()->create(['volgorde' => $i + 1] + $r);
                }
            }

            return $opdracht;
        });

        return redirect()->route('opdrachten.show', $opdracht->nummer)->with('melding', "Opdracht {$opdracht->nummer} aangemaakt.");
    }

    private function bewerkbare(int $nummer): Opdracht
    {
        $opdracht = Opdracht::where('nummer', $nummer)->firstOrFail();
        abort_unless($opdracht->isBewerkbaar(), 403, 'Opdrachten uit Gripp kun je niet wijzigen.');

        return $opdracht;
    }

    /** Wie aan een opdracht kan werken: werkplaats en medewerkers (actief), plus wie er al op staat. */
    private function mensen(?Opdracht $opdracht = null)
    {
        $al = $opdracht?->medewerkers->pluck('id')->all() ?? [];

        return User::whereIn('rol', [Rol::Werkplaats, Rol::Medewerker])
            ->where(fn ($q) => $q->where('actief', true)->orWhereIn('id', $al))
            ->orderBy('name')->get();
    }

    /** @return array{0: array, 1: list<int>} kopvelden en medewerkers */
    private function kopUit(Request $request): array
    {
        $data = $request->validate([
            'relatie' => ['required', 'string', 'max:255'],
            'contactpersoon_id' => ['nullable', 'integer'],
            'onderwerp' => ['required', 'string', 'max:255'],
            'klantreferentie' => ['nullable', 'string', 'max:255'],
            'leverdatum' => ['nullable', 'date'],
            'map' => ['nullable', 'string', 'max:500'],
            'factureren_op' => [$this->isKantoor($request) ? 'required' : 'nullable', Rule::enum(FacturerenOp::class)],
            'medewerkers' => ['array'],
            'medewerkers.*' => ['integer'],
        ], ['onderwerp.required' => 'Vul een naam voor de opdracht in.']);

        $medewerkers = User::whereIn('id', $data['medewerkers'] ?? [])
            ->whereIn('rol', [Rol::Werkplaats, Rol::Medewerker])->pluck('id')->all();

        return [RelatieKeuze::uit($data['relatie'], isset($data['contactpersoon_id']) ? (int) $data['contactpersoon_id'] : null) + [
            'onderwerp' => $data['onderwerp'],
            'klantreferentie' => $data['klantreferentie'] ?? null,
            'leverdatum' => $data['leverdatum'] ?? null,
            'map' => trim((string) ($data['map'] ?? '')) ?: null,
            'factureren_op' => $data['factureren_op'] ?? FacturerenOp::Vast->value,
        ], $medewerkers];
    }
}
