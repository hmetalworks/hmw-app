<?php

namespace App\Http\Controllers;

use App\Enums\Aanhef;
use App\Enums\FactuurVia;
use App\Enums\RelatieSoort;
use App\Models\Contactpersoon;
use App\Models\Logregel;
use App\Models\Offerte;
use App\Models\Opdracht;
use App\Models\Relatie;
use App\Offertes\Nummering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Relaties inzien, aanmaken en wijzigen. Relaties uit Gripp zijn alleen in te zien: de nachtelijke sync
 * zou wijzigingen in de app terugzetten. Verwijderen volgt pas na overleg met Stefan.
 */
class RelatiesController extends Controller
{
    public const FILTERS = ['klant' => 'Klanten', 'leverancier' => 'Leveranciers', 'prospect' => 'Prospects', 'inactief' => 'Niet actief'];

    public function index(Request $request): View
    {
        $zoek = (string) $request->query('zoek', '');
        $filter = array_key_exists($f = (string) $request->query('filter', ''), self::FILTERS) ? $f : null;

        $relaties = Relatie::query()
            ->zoek($zoek)
            ->when($filter === 'inactief', fn ($q) => $q->where('actief', false), fn ($q) => $q->where('actief', true))
            ->when(in_array($filter, ['klant', 'leverancier', 'prospect'], true), fn ($q) => $q->where('is_'.$filter, true))
            ->withCount('offertes')
            ->orderBy('naam')
            ->paginate(50)
            ->withQueryString();

        return view('relaties.index', ['relaties' => $relaties, 'zoek' => $zoek, 'filter' => $filter, 'filters' => self::FILTERS]);
    }

    public function show(Relatie $relatie): View
    {
        return view('relaties.show', [
            'relatie' => $relatie,
            'contactpersonen' => $relatie->contactpersonen()->orderByDesc('actief')->orderBy('voornaam')->orderBy('achternaam')->get(),
            'offertes' => $relatie->offertes()->with('groepen.regels')->orderByDesc('nummer')->limit(self::PER_BLOK)->get(),
            'aantalOffertes' => $relatie->offertes()->count(),
            'opdrachten' => $relatie->opdrachten()->with('groepen.regels')->orderByDesc('nummer')->limit(self::PER_BLOK)->get(),
            'aantalOpdrachten' => $relatie->opdrachten()->count(),
            'facturen' => $relatie->verkoopfacturen()->orderByDesc('datum')->orderByDesc('nummer')->limit(self::PER_BLOK)->get(),
            'aantalFacturen' => $relatie->verkoopfacturen()->count(),
            'inkoop' => $relatie->inkoopfacturen()->orderByDesc('datum')->orderByDesc('id')->limit(self::PER_BLOK)->get(),
            'aantalInkoop' => $relatie->inkoopfacturen()->count(),
            ...$this->kerngetallen($relatie),
        ]);
    }

    public const PER_BLOK = 10;

    /**
     * Omzet per jaar (verzonden facturen, excl. btw; de laatste 5 jaar) en wat nog open staat (incl. btw).
     *
     * @return array{omzetPerJaar: array<int,int>, openstaand: int, teLaat: int}
     */
    private function kerngetallen(Relatie $relatie): array
    {
        $facturen = $relatie->verkoopfacturen()->where('status', 'verzonden')->get(['datum', 'vervaldatum', 'excl_cent', 'incl_cent', 'open_cent', 'status']);
        $omzet = $facturen->groupBy(fn ($f) => (int) $f->datum->format('Y'))->map->sum('excl_cent')->sortKeysDesc()->take(5)->all();
        $open = $facturen->filter(fn ($f) => in_array($f->betaalstatus(), ['open', 'te laat'], true));

        return [
            'omzetPerJaar' => $omzet,
            'openstaand' => (int) $open->sum('open_cent'),
            'teLaat' => (int) $open->filter(fn ($f) => $f->betaalstatus() === 'te laat')->sum('open_cent'),
        ];
    }

    public function create(): View
    {
        return view('relaties.form', ['relatie' => new Relatie(['soort' => RelatieSoort::Bedrijf, 'is_klant' => true, 'land' => 'NL',
            'factuur_via' => FactuurVia::Email, 'actief' => true, 'betaaltermijn_dagen' => 30]), 'volgendNummer' => self::volgendKlantnummer()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $velden = $this->gegevensUit($request);
        $relatie = DB::transaction(function () use ($velden) {
            return Relatie::create($velden + ['klantnummer' => self::volgendKlantnummer(true), 'actief' => true]);
        });

        return redirect()->route('relaties.show', $relatie)->with('melding', "Relatie {$relatie->klantnummer} aangemaakt.");
    }

    public function edit(Relatie $relatie): View
    {
        $this->magWijzigen($relatie);

        return view('relaties.form', ['relatie' => $relatie, 'volgendNummer' => null]);
    }

    public function update(Request $request, Relatie $relatie): RedirectResponse
    {
        $this->magWijzigen($relatie);
        $relatie->update($this->gegevensUit($request) + ['actief' => $request->boolean('actief')]);

        return redirect()->route('relaties.show', $relatie)->with('melding', 'Gegevens opgeslagen.');
    }

    public function contactCreate(Relatie $relatie): View
    {
        $this->magWijzigen($relatie);

        return view('relaties.contactpersoon', ['relatie' => $relatie, 'contact' => new Contactpersoon(['actief' => true])]);
    }

    public function contactStore(Request $request, Relatie $relatie): RedirectResponse
    {
        $this->magWijzigen($relatie);
        $relatie->contactpersonen()->create($this->contactUit($request) + ['actief' => true]);

        return redirect()->route('relaties.show', $relatie)->with('melding', 'Contactpersoon toegevoegd.');
    }

    public function contactEdit(Relatie $relatie, Contactpersoon $contact): View
    {
        $this->magWijzigen($relatie, $contact);

        return view('relaties.contactpersoon', ['relatie' => $relatie, 'contact' => $contact]);
    }

    public function contactUpdate(Request $request, Relatie $relatie, Contactpersoon $contact): RedirectResponse
    {
        $this->magWijzigen($relatie, $contact);
        $contact->update($this->contactUit($request) + ['actief' => $request->boolean('actief')]);

        return redirect()->route('relaties.show', $relatie)->with('melding', 'Contactpersoon opgeslagen.');
    }

    /** Alleen relaties uit de app zonder offertes; anders: op niet actief zetten. */
    public function destroy(Relatie $relatie): RedirectResponse
    {
        $this->magWijzigen($relatie);
        // Zolang de Gripp-sync draait, zou hij een verwijderde Gripp-relatie terugzetten. Opschonen doen we later in één keer.
        abort_if($relatie->uitGripp(), 403, 'Een relatie uit Gripp kan nog niet weg. Zet hem op niet actief.');
        if ($n = $relatie->offertes()->count()) {
            return back()->withErrors(['verwijderen' => "Deze relatie heeft {$n} ".($n === 1 ? 'offerte' : 'offertes').'. Verwijder die eerst, of zet de relatie op niet actief.']);
        }
        if ($n = $relatie->opdrachten()->count()) {
            return back()->withErrors(['verwijderen' => "Deze relatie heeft {$n} ".($n === 1 ? 'opdracht' : 'opdrachten').'. Verwijder die eerst, of zet de relatie op niet actief.']);
        }
        if ($n = $relatie->verkoopfacturen()->count()) {
            return back()->withErrors(['verwijderen' => "Deze relatie heeft {$n} ".($n === 1 ? 'factuur' : 'facturen').'. Zet de relatie op niet actief.']);
        }
        DB::transaction(function () use ($relatie) {
            $relatie->contactpersonen()->delete();
            $relatie->delete();
            Logregel::schrijf('relatie verwijderd', "Relatie {$relatie->klantnummer} ({$relatie->naam}) verwijderd.");
        });

        return redirect()->route('relaties.index')->with('melding', "Relatie {$relatie->naam} verwijderd.");
    }

    /** Alleen als de contactpersoon op geen enkele offerte staat; anders uitzetten. */
    public function contactDestroy(Relatie $relatie, Contactpersoon $contact): RedirectResponse
    {
        $this->magWijzigen($relatie, $contact);
        abort_if($contact->gripp_id !== null, 403, 'Een contactpersoon uit Gripp kan nog niet weg. Zet hem uit.');
        if ($n = Offerte::where('contactpersoon_id', $contact->id)->count() + Opdracht::where('contactpersoon_id', $contact->id)->count()) {
            return back()->withErrors(['verwijderen' => "{$contact->volledigeNaam()} staat op {$n} ".($n === 1 ? 'offerte of opdracht' : 'offertes of opdrachten').'. Zet de contactpersoon uit in plaats van verwijderen.']);
        }
        DB::transaction(function () use ($relatie, $contact) {
            $contact->delete();
            Logregel::schrijf('contactpersoon verwijderd', "Contactpersoon {$contact->volledigeNaam()} van {$relatie->naam} ({$relatie->klantnummer}) verwijderd.");
        });

        return redirect()->route('relaties.show', $relatie)->with('melding', "Contactpersoon {$contact->volledigeNaam()} verwijderd.");
    }

    /** Doornummeren na het hoogste klantnummer (Gripp en app samen); een verwijderd nummer komt niet terug. */
    public static function volgendKlantnummer(bool $vastleggen = false): int
    {
        return Nummering::volgendKlantnummer($vastleggen);
    }

    private function magWijzigen(Relatie $relatie, ?Contactpersoon $contact = null): void
    {
        abort_if($contact && $contact->relatie_id !== $relatie->id, 404);
    }

    private function gegevensUit(Request $request): array
    {
        $tekst = ['nullable', 'string', 'max:255'];
        $v = $request->validate([
            'soort' => ['required', Rule::enum(RelatieSoort::class)],
            'naam' => ['required', 'string', 'max:255'],
            'statutaire_naam' => $tekst,
            'aanhef' => ['nullable', Rule::enum(Aanhef::class)],
            'voornaam' => $tekst, 'tussenvoegsel' => ['nullable', 'string', 'max:20'], 'achternaam' => $tekst,
            'straat' => $tekst, 'huisnummer' => ['nullable', 'string', 'max:20'], 'postcode' => ['nullable', 'string', 'max:12'],
            'plaats' => $tekst, 'land' => ['required', 'string', 'size:2'],
            'telefoon' => ['nullable', 'string', 'max:30'], 'mobiel' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'], 'website' => $tekst,
            'kvk_nummer' => ['nullable', 'string', 'max:20'], 'btw_nummer' => ['nullable', 'string', 'max:30'],
            'iban' => ['nullable', 'string', 'max:40'], 'iban_tenaamstelling' => $tekst, 'bic' => ['nullable', 'string', 'max:15'],
            'betaaltermijn_dagen' => ['nullable', 'integer', 'min:0', 'max:365'],
            'factuur_via' => ['required', Rule::enum(FactuurVia::class)],
            'factuur_email' => ['nullable', 'email', 'max:255'],
            'factuur_tav' => $tekst, 'factuur_straat' => $tekst, 'factuur_huisnummer' => ['nullable', 'string', 'max:20'],
            'factuur_postcode' => ['nullable', 'string', 'max:12'], 'factuur_plaats' => $tekst,
            'notitie' => ['nullable', 'string', 'max:5000'],
        ], [
            'naam.required' => 'Vul een naam in.',
            'email.email' => 'Dit is geen geldig e-mailadres.',
            'factuur_email.email' => 'Dit is geen geldig e-mailadres.',
        ]);

        $v['land'] = strtoupper($v['land']);
        $v['iban'] = isset($v['iban']) ? strtoupper(str_replace(' ', '', $v['iban'])) : null;
        $v['postcode'] = isset($v['postcode']) ? strtoupper($v['postcode']) : null;
        foreach (['is_klant', 'is_leverancier', 'is_prospect', 'factuuradres_apart', 'btw_verlegd'] as $vinkje) {
            $v[$vinkje] = $request->boolean($vinkje);
        }
        if (! $v['factuuradres_apart']) {
            foreach (['factuur_tav', 'factuur_straat', 'factuur_huisnummer', 'factuur_postcode', 'factuur_plaats'] as $veld) {
                $v[$veld] = null;
            }
        }
        $v['factuur_land'] = $v['factuuradres_apart'] ? $v['land'] : null;

        return $v;
    }

    private function contactUit(Request $request): array
    {
        $tekst = ['nullable', 'string', 'max:255'];
        $v = $request->validate([
            'aanhef' => ['nullable', Rule::enum(Aanhef::class)],
            'voornaam' => $tekst, 'tussenvoegsel' => ['nullable', 'string', 'max:20'], 'achternaam' => ['required_without:voornaam', 'nullable', 'string', 'max:255'],
            'functie' => $tekst, 'afdeling' => $tekst,
            'email' => ['nullable', 'email', 'max:255'],
            'telefoon' => ['nullable', 'string', 'max:30'], 'mobiel' => ['nullable', 'string', 'max:30'],
        ], [
            'achternaam.required_without' => 'Vul een voornaam of achternaam in.',
            'email.email' => 'Dit is geen geldig e-mailadres.',
        ]);

        return $v;
    }
}
