<?php

namespace App\Http\Controllers;

use App\Facturen\InformerBijwerken;
use App\Informer\InformerClient;
use App\Informer\InformerFout;
use App\Models\Verkoopfactuur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Verkoopfacturen (alleen Kantoor). Nu het archief uit Gripp: alleen inzien. */
class VerkoopfacturenController extends Controller
{
    /** Tabbladen (zoals Gripp); standaard Open (verstuurd, nog niet betaald, ook te laat). */
    public const FILTERS = ['open' => 'Open', 'te laat' => 'Te laat', 'concept' => 'Concept', 'betaald' => 'Betaald', 'alle' => 'Alle'];

    public function index(Request $request): View
    {
        $zoek = trim((string) $request->input('zoek'));
        $jaar = $request->integer('jaar') ?: null;
        $filter = array_key_exists((string) $request->input('filter'), self::FILTERS) ? $request->input('filter') : 'open';

        $basis = fn () => Verkoopfactuur::query()
            ->when($jaar, fn ($q) => $q->whereYear('datum', $jaar))
            ->when($zoek !== '', fn ($q) => $q->where(fn ($q) => $q->where('nummer', 'like', "%{$zoek}%")
                ->orWhere('relatie_naam', 'like', "%{$zoek}%")->orWhere('onderwerp', 'like', "%{$zoek}%")
                ->orWhere('klantreferentie', 'like', "%{$zoek}%")));
        $aantallen = collect(self::FILTERS)->map(fn ($n, $f) => self::filter($basis(), $f)->count())->all();
        $query = self::filter($basis(), $filter);

        $totalen = (clone $query)->selectRaw('count(*) as aantal, coalesce(sum(excl_cent),0) as excl, coalesce(sum(open_cent),0) as open')->first();

        return view('verkoopfacturen.index', [
            'facturen' => $query->orderByDesc('datum')->orderByDesc('nummer')->paginate(50)->withQueryString(),
            'zoek' => $zoek, 'jaar' => $jaar, 'filter' => $filter, 'totalen' => $totalen, 'aantallen' => $aantallen,
            'jaren' => $this->jaren(),
        ]);
    }

    public function show(int $nummer): View
    {
        return view('verkoopfacturen.show', ['factuur' => Verkoopfactuur::where('nummer', $nummer)->with('regels', 'opdracht')->firstOrFail()]);
    }

    /** Concept in Informer (nog geen nummer). */
    public function concept(Verkoopfactuur $factuur): View|RedirectResponse
    {
        if ($factuur->nummer) {
            return redirect($factuur->url());
        }

        return view('verkoopfacturen.show', ['factuur' => $factuur->load('regels', 'opdracht')]);
    }

    /** "Open in Informer": rechtstreeks naar deze factuur in Informer; het adres wordt zo nodig eerst opgevraagd. */
    public function informer(Verkoopfactuur $factuur, InformerClient $informer): RedirectResponse
    {
        abort_if($factuur->bron !== 'app' || ! $factuur->informer_id, 404);
        if (! $factuur->pdf_url) {
            try {
                $gegevens = $informer->factuur((int) $factuur->informer_id);
                $link = $gegevens ? InformerBijwerken::link($gegevens) : null;
                if ($link) {
                    $factuur->update(['pdf_url' => $link]);
                }
            } catch (InformerFout) {
                // Dan de algemene facturenpagina van Informer.
            }
        }

        return redirect()->away($factuur->pdf_url ?: config('informer.scherm'));
    }

    /** PDF zoals Gripp hem maakte, of (factuur uit de app) de factuur in Informer. */
    public function pdf(int $nummer): RedirectResponse
    {
        $factuur = Verkoopfactuur::where('nummer', $nummer)->firstOrFail();
        abort_if(! $factuur->pdf_url, 404);

        return redirect()->away($factuur->pdf_url);
    }

    /** Knop "Bijwerken uit Informer": nummer, bedragen en betaalstatus van app-facturen ophalen. */
    public function bijwerken(Request $request, InformerClient $informer): RedirectResponse
    {
        $opdrachtId = $request->integer('opdracht') ?: null;
        try {
            $t = (new InformerBijwerken($informer))->draai($opdrachtId);
        } catch (InformerFout $e) {
            return back()->with('melding', 'Bijwerken uit Informer lukte niet. '.$e->getMessage());
        }
        $melding = $t['bijgewerkt'] === 0 && $t['verwijderd'] === 0 ? 'Niets bij te werken uit Informer.'
            : 'Bijgewerkt uit Informer: '.$t['bijgewerkt'].($t['verwijderd'] ? ', '.$t['verwijderd'].' verwijderd concept weggehaald' : '').'.';

        return back()->with('melding', $melding);
    }

    private static function filter($q, string $filter)
    {
        return $q->when($filter === 'concept', fn ($q) => $q->where('status', 'concept'))
            ->when($filter === 'betaald', fn ($q) => $q->where('status', 'verzonden')->where(fn ($q) => $q->where('open_cent', 0)
                ->orWhere(fn ($q) => $q->where('incl_cent', '<', 0)->where('open_cent', '>=', 0))))
            ->when(in_array($filter, ['open', 'te laat'], true), fn ($q) => $q->where('status', 'verzonden')->where('open_cent', '!=', 0)
                ->where(fn ($q) => $q->where('incl_cent', '>=', 0)->orWhere('open_cent', '<', 0)))
            ->when($filter === 'te laat', fn ($q) => $q->whereDate('vervaldatum', '<', today()));
    }

    /** @return list<int> */
    private function jaren(): array
    {
        return Verkoopfactuur::query()->pluck('datum')->map(fn ($d) => (int) $d->format('Y'))->unique()->sortDesc()->values()->all();
    }
}
