<?php

namespace App\Http\Controllers;

use App\Models\Eenheid;
use App\Models\Offerte;
use App\Models\Offertegroep;
use App\Models\Product;
use App\Support\Invoer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stap 2b.3: regels van een groep invullen, toevoegen en verwijderen (alleen offertes uit de app).
 */
class OfferteRegelsController extends Controller
{
    /** Alle regels van een groep in één keer opslaan (het formulier onder de groep). */
    public function update(Request $request, int $nummer, int $groep): RedirectResponse
    {
        $groep = $this->groep($nummer, $groep);
        $invoer = $request->validate([
            'regels' => ['array'],
            'regels.*' => ['array'],
            'regels.*.omschrijving' => ['nullable', 'string', 'max:5000'],
            'regels.*.aantal' => ['nullable', 'string', 'max:30'],
            'regels.*.eenheid' => ['nullable', 'string', 'max:30'],
            'regels.*.inkoop' => ['nullable', 'string', 'max:20'],
            'regels.*.verkoop' => ['nullable', 'string', 'max:20'],
            'regels.*.korting' => ['nullable', 'string', 'max:10'],
            'verwijder' => ['array'],
            'verwijder.*' => ['integer'],
        ]);

        $fouten = [];
        $wijzigingen = [];
        foreach ($groep->regels as $regel) {
            $r = $invoer['regels'][$regel->id] ?? null;
            if ($r === null) {
                continue;
            }
            $label = 'Regel '.$regel->volgorde.($regel->product_naam ? ' ('.$regel->product_naam.')' : '');

            $aantal = Invoer::getal($r['aantal'] ?? '0') ?? null;
            $verkoop = Invoer::centen($r['verkoop'] ?? '0');
            $inkoop = Invoer::centen($r['inkoop'] ?? '0');
            $korting = Invoer::getal($r['korting'] ?? '0');

            if ($aantal === null) {
                $fouten["regels.{$regel->id}.aantal"] = "{$label}: aantal is geen getal.";
            }
            if ($verkoop === null) {
                $fouten["regels.{$regel->id}.verkoop"] = "{$label}: verkoopprijs is geen bedrag (max. 2 decimalen).";
            }
            if ($inkoop === null) {
                $fouten["regels.{$regel->id}.inkoop"] = "{$label}: inkoopprijs is geen bedrag (max. 2 decimalen).";
            }
            if ($korting === null || $korting->isNegative() || $korting->isGreaterThan(100) || $korting->getScale() > 2) {
                $fouten["regels.{$regel->id}.korting"] = "{$label}: korting moet tussen 0 en 100 liggen.";
            }
            if ($fouten) {
                continue;
            }

            $wijzigingen[] = [$regel, [
                'omschrijving' => isset($r['omschrijving']) ? (trim(str_replace("\r\n", "\n", $r['omschrijving'])) ?: null) : null,
                'aantal' => (string) $aantal,
                'eenheid' => isset($r['eenheid']) && $r['eenheid'] !== '' ? $r['eenheid'] : $regel->eenheid,
                'verkoopprijs_cent' => $verkoop,
                'inkoopprijs_cent' => $inkoop,
                'korting_procent' => (string) $korting,
            ]];
        }
        if ($fouten) {
            throw ValidationException::withMessages($fouten);
        }

        DB::transaction(function () use ($groep, $wijzigingen, $invoer) {
            foreach ($wijzigingen as [$regel, $velden]) {
                $regel->update($velden);
            }
            $groep->regels()->whereIn('id', $invoer['verwijder'] ?? [])->delete();
            $this->hernummer($groep);
        });

        return redirect()->to(route('offertes.show', $nummer).'#groep-'.$groep->id)->with('melding', 'Regels opgeslagen.');
    }

    /** Regel toevoegen: een product (met zijn prijzen) of een vrije regel. */
    public function store(Request $request, int $nummer, int $groep): RedirectResponse
    {
        $groep = $this->groep($nummer, $groep);
        $data = $request->validate(['product' => ['nullable', 'integer']]);

        $volgorde = (int) $groep->regels()->max('volgorde') + 1;
        if (! empty($data['product'])) {
            $product = Product::with(['eenheid', 'btwTarief'])->where('nummer', $data['product'])->firstOrFail();
            $groep->regels()->create([
                'volgorde' => $volgorde,
                'product_id' => $product->id,
                'product_nummer' => $product->nummer,
                'product_naam' => $product->naam,
                'omschrijving' => $product->omschrijving,
                'aantal' => '1',
                'eenheid' => $product->eenheid?->naam,
                'verkoopprijs_cent' => $product->verkoopprijs_cent,
                'inkoopprijs_cent' => $product->inkoopprijs_cent,
                'korting_procent' => '0',
                'btw_procent' => $product->btwTarief?->percentage ?? 21,
            ]);
        } else {
            $groep->regels()->create(['volgorde' => $volgorde, 'aantal' => '1', 'eenheid' => 'stuks', 'btw_procent' => 21]);
        }

        return redirect()->to(route('offertes.show', $nummer).'#groep-'.$groep->id)->with('melding', 'Regel toegevoegd.');
    }

    private function groep(int $nummer, int $groepId): Offertegroep
    {
        $offerte = Offerte::where('nummer', $nummer)->firstOrFail();
        abort_unless($offerte->isBewerkbaar(), 403, 'Offertes uit Gripp kun je niet wijzigen.');

        return $offerte->groepen()->with('regels')->findOrFail($groepId);
    }

    private function hernummer(Offertegroep $groep): void
    {
        foreach ($groep->regels()->orderBy('volgorde')->get()->values() as $i => $regel) {
            if ($regel->volgorde !== $i + 1) {
                $regel->update(['volgorde' => $i + 1]);
            }
        }
    }

    /** Eenheden voor de keuzelijst. */
    public static function eenheden(): array
    {
        return Eenheid::orderBy('naam')->pluck('naam')->all();
    }
}
