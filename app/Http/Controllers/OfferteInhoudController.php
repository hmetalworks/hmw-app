<?php

namespace App\Http\Controllers;

use App\Models\Offerte;
use App\Models\Offertegroep;
use App\Models\Offerteregel;
use App\Models\Product;
use App\Support\Invoer;
use Brick\Math\BigDecimal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stap 2b.3: de inhoud van een offerte (groepen en regels) opslaan, zoals Gripp: "Bewerken" → vrij aanpassen
 * (alles rekent live mee in de browser) → "Opslaan" bewaart alles in één keer, "Annuleren" laat alles zoals het was.
 * Alleen offertes uit de app; Gripp-offertes zijn alleen-lezen.
 */
class OfferteInhoudController extends Controller
{
    public function update(Request $request, int $nummer): JsonResponse
    {
        $offerte = Offerte::where('nummer', $nummer)->with('groepen.regels')->firstOrFail();
        abort_unless($offerte->isBewerkbaar(), 403, 'Offertes uit Gripp kun je niet wijzigen.');

        $invoer = $request->validate([
            'groepen' => ['present', 'array', 'max:200'],
            'groepen.*.id' => ['nullable', 'integer'],
            'groepen.*.naam' => ['nullable', 'string', 'max:255'],
            'groepen.*.omschrijving' => ['nullable', 'string', 'max:5000'],
            'groepen.*.aantal' => ['nullable', 'string', 'max:30'],
            'groepen.*.is_optie' => ['boolean'],
            'groepen.*.pakket_nummer' => ['nullable', 'integer'],
            'groepen.*.regels' => ['present', 'array', 'max:300'],
            'groepen.*.regels.*.id' => ['nullable', 'integer'],
            'groepen.*.regels.*.kopie_van' => ['nullable', 'integer'],
            'groepen.*.regels.*.product_nummer' => ['nullable', 'integer'],
            'groepen.*.regels.*.omschrijving' => ['nullable', 'string', 'max:5000'],
            'groepen.*.regels.*.aantal' => ['nullable', 'string', 'max:30'],
            'groepen.*.regels.*.eenheid' => ['nullable', 'string', 'max:30'],
            'groepen.*.regels.*.verkoop' => ['nullable', 'string', 'max:20'],
            'groepen.*.regels.*.inkoop' => ['nullable', 'string', 'max:20'],
            'groepen.*.regels.*.korting' => ['nullable', 'string', 'max:10'],
        ]);

        $bestaandeGroepen = $offerte->groepen->keyBy('id');
        $bestaandeRegels = $offerte->groepen->flatMap->regels->keyBy('id');

        // Eerst alles controleren, dan pas opslaan (alles of niets).
        $fouten = [];
        $plan = [];
        foreach ($invoer['groepen'] as $g => $groep) {
            $letter = (new Offertegroep)->letter($g);
            if (! empty($groep['id']) && ! $bestaandeGroepen->has($groep['id'])) {
                abort(404);
            }
            $aantal = $this->getal($groep['aantal'] ?? '1');
            if ($aantal === null || $aantal->isNegativeOrZero()) {
                $fouten["groepen.$g.aantal"] = "Groep $letter: aantal moet groter dan 0 zijn.";
            }
            $regels = [];
            foreach ($groep['regels'] as $r => $regel) {
                $label = "Groep $letter, regel ".($r + 1);
                if (! empty($regel['id']) && ! $bestaandeRegels->has($regel['id'])) {
                    abort(404);
                }
                $velden = $this->regelVelden($regel, $label, "groepen.$g.regels.$r", $fouten);
                $regels[] = [$regel, $velden];
            }
            $plan[] = [$groep, $aantal, $regels];
        }
        if ($fouten) {
            throw ValidationException::withMessages($fouten);
        }

        DB::transaction(function () use ($offerte, $plan, $bestaandeGroepen, $bestaandeRegels) {
            $houdGroepen = [];
            $houdRegels = [];
            foreach ($plan as $g => [$groep, $aantal, $regels]) {
                $velden = [
                    'volgorde' => $g + 1,
                    'naam' => trim((string) ($groep['naam'] ?? '')) ?: null,
                    'omschrijving' => $this->tekst($groep['omschrijving'] ?? null),
                    'aantal' => (string) $aantal,
                    'is_optie' => (bool) ($groep['is_optie'] ?? false),
                ];
                if (! empty($groep['id'])) {
                    $model = $bestaandeGroepen[$groep['id']];
                    $model->update($velden);
                } else {
                    $model = $offerte->groepen()->create($velden + ['pakket_nummer' => $groep['pakket_nummer'] ?? null]);
                }
                $houdGroepen[] = $model->id;

                foreach ($regels as $r => [$regel, $regelVelden]) {
                    $regelVelden['volgorde'] = $r + 1;
                    $regelVelden['offertegroep_id'] = $model->id;
                    if (! empty($regel['id'])) {
                        $bestaandeRegels[$regel['id']]->update($regelVelden);
                        $houdRegels[] = $regel['id'];
                    } else {
                        $houdRegels[] = Offerteregel::create($regelVelden + $this->productVelden($regel, $bestaandeRegels))->id;
                    }
                }
            }
            Offerteregel::whereIn('offertegroep_id', $offerte->groepen()->select('id'))->whereNotIn('id', $houdRegels)->delete();
            $offerte->groepen()->whereNotIn('id', $houdGroepen)->delete();
        });

        return response()->json(['ok' => true]);
    }

    /** Ingetypte waarden van een regel → kolommen; fouten in $fouten. */
    private function regelVelden(array $regel, string $label, string $pad, array &$fouten): array
    {
        $aantal = $this->getal($regel['aantal'] ?? '0');
        $verkoop = $this->centen($regel['verkoop'] ?? '0');
        $inkoop = $this->centen($regel['inkoop'] ?? '0');
        $korting = $this->getal($regel['korting'] ?? '0');

        if ($aantal === null) {
            $fouten["$pad.aantal"] = "$label: aantal is geen getal.";
        }
        if ($verkoop === null) {
            $fouten["$pad.verkoop"] = "$label: prijs is geen bedrag (max. 2 decimalen).";
        }
        if ($inkoop === null) {
            $fouten["$pad.inkoop"] = "$label: inkoop is geen bedrag (max. 2 decimalen).";
        }
        if ($korting === null || $korting->isNegative() || $korting->isGreaterThan(100) || $korting->getScale() > 2) {
            $fouten["$pad.korting"] = "$label: korting moet tussen 0 en 100 liggen.";
        }

        return [
            'omschrijving' => $this->tekst($regel['omschrijving'] ?? null),
            'aantal' => (string) $aantal,
            'eenheid' => ($regel['eenheid'] ?? '') !== '' ? $regel['eenheid'] : 'stuks',
            'verkoopprijs_cent' => $verkoop,
            'inkoopprijs_cent' => $inkoop,
            'korting_procent' => (string) $korting,
        ];
    }

    /** Product van een nieuwe regel: kopie van een bestaande regel, een product uit de lijst, of een vrije regel. */
    private function productVelden(array $regel, $bestaandeRegels): array
    {
        if (! empty($regel['kopie_van']) && $bestaandeRegels->has($regel['kopie_van'])) {
            $bron = $bestaandeRegels[$regel['kopie_van']];

            return $bron->only(['product_id', 'product_nummer', 'product_naam', 'btw_procent']);
        }
        if (! empty($regel['product_nummer'])) {
            $product = Product::with('btwTarief')->where('nummer', $regel['product_nummer'])->first();
            if ($product) {
                return [
                    'product_id' => $product->id,
                    'product_nummer' => $product->nummer,
                    'product_naam' => $product->naam,
                    'btw_procent' => $product->btwTarief?->percentage ?? 21,
                ];
            }
        }

        return ['btw_procent' => 21];
    }

    private function getal(?string $tekst): ?BigDecimal
    {
        return trim((string) $tekst) === '' ? BigDecimal::zero() : Invoer::getal($tekst);
    }

    private function centen(?string $tekst): ?int
    {
        return trim((string) $tekst) === '' ? 0 : Invoer::centen($tekst);
    }

    private function tekst(?string $tekst): ?string
    {
        return trim(str_replace("\r\n", "\n", (string) $tekst)) ?: null;
    }
}
