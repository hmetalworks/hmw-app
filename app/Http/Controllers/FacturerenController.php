<?php

namespace App\Http\Controllers;

use App\Facturen\FactuurOpbouw;
use App\Informer\InformerClient;
use App\Informer\InformerFout;
use App\Models\Opdracht;
use App\Models\Verkoopfactuur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Stap 7a: factureren vanuit een opdracht (alleen Kantoor). Eerst een voorbeeld, dan een conceptfactuur in Informer.
 * Definitief maken en versturen doet Stefan in Informer; daar krijgt de factuur zijn nummer.
 */
class FacturerenController extends Controller
{
    public function show(Request $request, int $nummer): View
    {
        $opdracht = Opdracht::where('nummer', $nummer)->with('relatie', 'groepen.regels')->firstOrFail();
        $verlegd = $request->has('verlegd') ? $request->boolean('verlegd') : (bool) $opdracht->relatie?->btw_verlegd;

        return view('opdrachten.factureren', [
            'opdracht' => $opdracht,
            'factuur' => FactuurOpbouw::voor($opdracht, $verlegd),
            'eerder' => Verkoopfactuur::where('opdracht_id', $opdracht->id)->orderBy('datum')->get(),
            'ingesteld' => InformerClient::uitConfig()->isIngesteld(),
        ]);
    }

    public function store(Request $request, int $nummer, InformerClient $informer): RedirectResponse
    {
        $opdracht = Opdracht::where('nummer', $nummer)->with('relatie', 'groepen.regels')->firstOrFail();
        $velden = $request->validate(['datum' => ['required', 'date'], 'btw_verlegd' => ['nullable', 'boolean'], 'archiveren' => ['nullable', 'boolean']]);
        $terug = fn (string $fout) => redirect()->route('opdrachten.factureren', $nummer)->withErrors(['informer' => $fout])->withInput();

        if (! $opdracht->relatie) {
            return $terug('Deze opdracht heeft geen klant uit Relaties. Kies eerst een klant bij Gegevens.');
        }
        $factuur = FactuurOpbouw::voor($opdracht, (bool) ($velden['btw_verlegd'] ?? false));
        if ($factuur->regels === []) {
            return $terug('Er staat niets te factureren op deze opdracht (alleen opties of lege regels).');
        }
        if (! $informer->isIngesteld()) {
            return $terug('De koppeling met Informer is nog niet ingesteld.');
        }
        if ($factuur->btwVerlegd && blank($opdracht->relatie->btw_nummer)) {
            return $terug('Voor btw verlegd moet het btw-nummer van de klant op de factuur. Vul het eerst in bij de relatie.');
        }
        if ($factuur->btwVerlegd && (blank(config('informer.btw_verlegd_id')) || blank(config('informer.grootboek_verlegd_id')))) {
            return $terug('Btw verlegd is in de app nog niet ingesteld (tarief en grootboek in Informer).');
        }

        try {
            $relatieId = $informer->relatieVoor($opdracht->relatie);
            $informerId = $informer->conceptfactuur($factuur->voorInformer($relatieId, $velden['datum']));
        } catch (InformerFout $e) {
            return $terug($e->getMessage());
        }

        $totalen = $factuur->totalen();
        DB::transaction(function () use ($opdracht, $factuur, $totalen, $velden, $informerId, $request) {
            $vf = Verkoopfactuur::create([
                'nummer' => null, 'datum' => $velden['datum'], 'relatie_id' => $opdracht->relatie_id, 'relatie_naam' => $opdracht->relatie->naam,
                'contactpersoon_naam' => $opdracht->contactpersoon_naam, 'onderwerp' => $opdracht->onderwerp,
                'klantreferentie' => $opdracht->klantreferentie, 'status' => 'concept',
                'excl_cent' => $totalen['excl'], 'incl_cent' => $totalen['incl'], 'open_cent' => 0, 'opdracht_id' => $opdracht->id,
                'bron' => 'app', 'btw_verlegd' => $factuur->btwVerlegd, 'informer_id' => $informerId, 'gemaakt_door' => $request->user()->name,
            ]);
            foreach ($factuur->regels as $i => $r) {
                [$naam, $oms] = array_pad(explode("\n", $r['omschrijving'], 2), 2, null);
                $vf->regels()->create(['volgorde' => $i + 1, 'is_groep' => $r['soort'] === 'groep', 'naam' => $naam, 'omschrijving' => $oms,
                    'aantal' => (float) ($r['aantal'] ?? 0), 'eenheid' => $r['eenheid'], 'prijs_cent' => $r['prijs_cent'] ?? 0,
                    'korting_procent' => $r['korting'], 'btw_procent' => $factuur->btwVerlegd ? 0 : 21, 'grootboek' => $factuur->grootboek()]);
            }
            if ($velden['archiveren'] ?? true) {
                $opdracht->update(['gearchiveerd_op' => $opdracht->gearchiveerd_op ?? now()]);
            }
        });

        return redirect()->route('opdrachten.show', $nummer)
            ->with('melding', 'Conceptfactuur staat in Informer. Open hem daar, controleer en verstuur: dan krijgt hij zijn nummer.');
    }
}
