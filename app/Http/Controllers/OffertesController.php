<?php

namespace App\Http\Controllers;

use App\Enums\OfferteStatus;
use App\Models\Eenheid;
use App\Models\Instelling;
use App\Models\Offerte;
use App\Models\Pakket;
use App\Models\Product;
use App\Offertes\Berekening;
use App\Offertes\Concept;
use App\Offertes\OffertePdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Stap 2a: offertes inzien (alle jaren, uit Gripp) – alleen Kantoor, want er staan prijzen in.
 */
class OffertesController extends Controller
{
    public function index(Request $request): View
    {
        $zoek = (string) $request->query('zoek', '');
        // Tabbladen: de statussen + Alle; standaard Verzonden (daar wacht je op).
        $tabbladen = collect(OfferteStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->put('alle', 'Alle')->all();
        $tab = array_key_exists((string) $request->query('status'), $tabbladen) ? (string) $request->query('status') : OfferteStatus::Verzonden->value;
        $status = OfferteStatus::tryFrom($tab);
        $aantallen = collect($tabbladen)->map(fn ($n, $t) => Offerte::query()->zoek($zoek)
            ->when(OfferteStatus::tryFrom($t), fn ($q, $s) => $q->where('status', $s))->count())->all();

        $offertes = Offerte::query()
            ->zoek($zoek)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->with('groepen.regels')
            ->orderByDesc('nummer')
            ->paginate(50)
            ->withQueryString();

        return view('offertes.index', [
            'offertes' => $offertes,
            'zoek' => $zoek,
            'tab' => $tab, 'tabbladen' => $tabbladen, 'aantallen' => $aantallen,
        ]);
    }

    public function show(int $nummer): View
    {
        return $this->scherm(Offerte::where('nummer', $nummer)->with('groepen.regels')->firstOrFail());
    }

    /** Stap 2c: de offerte als PDF (in een nieuw tabblad), zoals het Gripp-sjabloon. */
    public function pdf(int $nummer): Response
    {
        $offerte = Offerte::where('nummer', $nummer)->with('groepen.regels', 'relatie')->firstOrFail();

        return response(OffertePdf::maak($offerte), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.OffertePdf::bestandsnaam($offerte).'"',
        ]);
    }

    /** Stap 2b.7: nieuwe of gedupliceerde offerte die nog niet bestaat (geen nummer tot Opslaan). */
    public function concept(string $token): View
    {
        $concept = Concept::haal($token);

        return $this->scherm(Concept::alsOfferte($concept), [
            'token' => $token,
            'titel' => $concept['titel'],
            'opslaan' => route('offertes.concept.opslaan', $token),
            'annuleren' => route('offertes.concept.annuleren', $token),
        ]);
    }

    private function scherm(Offerte $offerte, ?array $concept = null): View
    {
        $groepen = $offerte->groepen->values()->map(fn ($groep, $i) => [
            'groep' => $groep,
            'letter' => $groep->letter($i),
            'opbrengst' => $groep->opbrengst(),
        ]);

        return view('offertes.show', [
            'offerte' => $offerte,
            'concept' => $concept,
            'groepen' => $groepen,
            'totaal' => Berekening::opbrengst($offerte->telbareRegels(), Instelling::kostprijsPerUur(),
                Instelling::doelPerUur(), Instelling::MINIMUM_UREN_VOOR_METER),
            'totalen' => $offerte->totalen(),
            'gelijkAanGripp' => $offerte->gelijkAanGripp(),
            'bewerkbaar' => $offerte->isBewerkbaar() ? self::bewerkgegevens() : null,
        ]);
    }

    /** Keuzelijsten voor de Bewerken-stand: pakketten (met regels) en producten, als sjabloon voor de browser. */
    public static function bewerkgegevens(): array
    {
        $producten = Product::with(['eenheid', 'btwTarief'])->where('gearchiveerd', false)->orderBy('naam')->get();
        $pakketten = Pakket::with(['regels.product.btwTarief', 'regels.eenheid'])->where('gearchiveerd', false)->orderBy('nummer')->get();

        return [
            'eenheden' => Eenheid::orderBy('naam')->pluck('naam')->all(),
            'producten' => $producten->map(fn (Product $p) => [
                'kopie_van' => null, 'product_nummer' => $p->nummer, 'product_naam' => $p->naam, 'omschrijving' => $p->omschrijving,
                'aantal' => '1', 'eenheid' => $p->eenheid?->naam ?? 'stuks', 'verkoop' => $p->verkoopprijs_cent,
                'inkoop' => $p->inkoopprijs_cent, 'korting' => '0', 'btw' => $p->btwTarief?->percentage ?? 21,
            ])->values()->all(),
            'pakketten' => $pakketten->map(fn (Pakket $p) => [
                'nummer' => $p->nummer,
                'naam' => $p->naam,
                'regels' => $p->regels->map(fn ($r) => [
                    'kopie_van' => null, 'product_nummer' => $r->product?->nummer, 'product_naam' => $r->product?->naam,
                    'omschrijving' => $r->omschrijving, 'aantal' => (string) $r->aantal, 'eenheid' => $r->eenheid?->naam ?? 'stuks',
                    'verkoop' => $r->verkoopprijs_cent, 'inkoop' => $r->inkoopprijs_cent, 'korting' => (string) $r->korting_procent,
                    'btw' => $r->product?->btwTarief?->percentage ?? 21,
                ])->values()->all(),
            ])->values()->all(),
        ];
    }
}
