<?php

namespace App\Http\Controllers;

use App\Models\Inkoopfactuur;
use App\Models\Inkoopfactuurbijlage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Inkoopfacturen: het archief uit Gripp (alleen inzien), met de bijlagen op de server. Alleen Kantoor. */
class InkoopfacturenController extends Controller
{
    public const FILTERS = ['open' => 'Open', 'te laat' => 'Te laat', 'betaald' => 'Betaald', 'alle' => 'Alle'];

    public function index(Request $request): View
    {
        $zoek = trim((string) $request->input('zoek'));
        $jaar = $request->integer('jaar') ?: null;
        $filter = array_key_exists((string) $request->input('filter'), self::FILTERS) ? $request->input('filter') : 'open';

        $basis = fn () => Inkoopfactuur::query()
            ->when($jaar, fn ($q) => $q->whereYear('datum', $jaar))
            ->when($zoek !== '', fn ($q) => $q->where(fn ($q) => $q->where('nummer', 'like', "%{$zoek}%")
                ->orWhere('relatie_naam', 'like', "%{$zoek}%")->orWhere('onderwerp', 'like', "%{$zoek}%")
                ->orWhere('boekstuk', 'like', "%{$zoek}%")));
        $aantallen = collect(self::FILTERS)->map(fn ($n, $f) => self::filter($basis(), $f)->count())->all();
        $query = self::filter($basis(), $filter);
        $totalen = (clone $query)->selectRaw('count(*) as aantal, coalesce(sum(excl_cent),0) as excl, coalesce(sum(open_cent),0) as open')->first();

        return view('inkoopfacturen.index', [
            'facturen' => $query->withCount('bijlagen')->orderByDesc('datum')->orderByDesc('id')->paginate(50)->withQueryString(),
            'zoek' => $zoek, 'jaar' => $jaar, 'filter' => $filter, 'totalen' => $totalen, 'aantallen' => $aantallen,
            'jaren' => Inkoopfactuur::query()->pluck('datum')->map(fn ($d) => (int) $d->format('Y'))->unique()->sortDesc()->values()->all(),
        ]);
    }

    public function show(Inkoopfactuur $factuur): View
    {
        return view('inkoopfacturen.show', ['factuur' => $factuur->load('regels.opdracht', 'bijlagen', 'relatie')]);
    }

    /** Bijlage bekijken (PDF/foto in de browser), vanaf de server. */
    public function bijlage(Inkoopfactuurbijlage $bijlage): StreamedResponse
    {
        abort_if(! $bijlage->pad || ! Storage::disk('local')->exists($bijlage->pad), 404, 'Deze bijlage is nog niet uit Gripp opgehaald.');

        return Storage::disk('local')->response($bijlage->pad, $bijlage->naam);
    }

    private static function filter($q, string $filter)
    {
        return $q->when($filter === 'betaald', fn ($q) => $q->where(fn ($q) => $q->where('open_cent', 0)
            ->orWhere(fn ($q) => $q->where('incl_cent', '<', 0)->where('open_cent', '>=', 0))))
            ->when(in_array($filter, ['open', 'te laat'], true), fn ($q) => $q->where('open_cent', '!=', 0)
                ->where(fn ($q) => $q->where('incl_cent', '>=', 0)->orWhere('open_cent', '<', 0)))
            ->when($filter === 'te laat', fn ($q) => $q->whereDate('vervaldatum', '<', today()));
    }
}
