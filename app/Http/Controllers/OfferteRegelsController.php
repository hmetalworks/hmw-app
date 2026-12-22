<?php

namespace App\Http\Controllers;

use App\Models\Eenheid;
use App\Models\Offerte;
use App\Models\Offertegroep;
use App\Models\Offerteregel;
use App\Models\Product;
use App\Support\Bedrag;
use App\Support\Invoer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stap 2b.3: regels en groepen bewerken zoals in Gripp (alleen offertes uit de app).
 * Een veld wordt vanzelf opgeslagen zodra je het verlaat (PATCH per regel).
 */
class OfferteRegelsController extends Controller
{
    /** Eén of meer velden van één regel opslaan. Antwoordt met JSON. */
    public function update(Request $request, int $nummer, int $regel): JsonResponse
    {
        $regel = $this->regel($nummer, $regel);
        $invoer = $request->validate([
            'omschrijving' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'aantal' => ['sometimes', 'nullable', 'string', 'max:30'],
            'eenheid' => ['sometimes', 'nullable', 'string', 'max:30'],
            'inkoop' => ['sometimes', 'nullable', 'string', 'max:20'],
            'verkoop' => ['sometimes', 'nullable', 'string', 'max:20'],
            'korting' => ['sometimes', 'nullable', 'string', 'max:10'],
        ]);

        $velden = [];
        $fouten = [];
        if (array_key_exists('omschrijving', $invoer)) {
            $velden['omschrijving'] = trim(str_replace("\r\n", "\n", (string) $invoer['omschrijving'])) ?: null;
        }
        if (array_key_exists('aantal', $invoer)) {
            $aantal = Invoer::getal($invoer['aantal'] ?? '0') ?? (trim((string) $invoer['aantal']) === '' ? Invoer::getal('0') : null);
            $aantal === null ? $fouten['aantal'] = 'Aantal is geen getal.' : $velden['aantal'] = (string) $aantal;
        }
        if (! empty($invoer['eenheid'])) {
            $velden['eenheid'] = $invoer['eenheid'];
        }
        foreach (['verkoop' => 'verkoopprijs_cent', 'inkoop' => 'inkoopprijs_cent'] as $veld => $kolom) {
            if (array_key_exists($veld, $invoer)) {
                $centen = trim((string) $invoer[$veld]) === '' ? 0 : Invoer::centen($invoer[$veld]);
                $centen === null ? $fouten[$veld] = ucfirst($veld).'prijs is geen bedrag (max. 2 decimalen).' : $velden[$kolom] = $centen;
            }
        }
        if (array_key_exists('korting', $invoer)) {
            $korting = trim((string) $invoer['korting']) === '' ? Invoer::getal('0') : Invoer::getal($invoer['korting']);
            if ($korting === null || $korting->isNegative() || $korting->isGreaterThan(100) || $korting->getScale() > 2) {
                $fouten['korting'] = 'Korting moet tussen 0 en 100 liggen.';
            } else {
                $velden['korting_procent'] = (string) $korting;
            }
        }
        if ($fouten) {
            throw ValidationException::withMessages($fouten);
        }

        $regel->update($velden);

        return response()->json(['totaal_cent' => $regel->totaalCent(), 'totaal' => Bedrag::tekst($regel->totaalCent())]);
    }

    /** Regel toevoegen onderaan de groep: een product (met zijn prijzen) of een vrije regel. */
    public function store(Request $request, int $nummer, int $groep): RedirectResponse
    {
        $groep = $this->groep($nummer, $groep);
        $data = $request->validate(['product' => ['nullable', 'integer']]);

        $volgorde = (int) $groep->regels()->max('volgorde') + 1;
        if (! empty($data['product'])) {
            $product = Product::with(['eenheid', 'btwTarief'])->where('nummer', $data['product'])->firstOrFail();
            $regel = $groep->regels()->create([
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
            $regel = $groep->regels()->create(['volgorde' => $volgorde, 'aantal' => '1', 'eenheid' => 'stuks', 'btw_procent' => 21]);
        }

        return $this->terug($nummer, 'regel-'.$regel->id, 'Regel toegevoegd.');
    }

    /** Kopie van de regel, direct eronder. */
    public function dupliceer(int $nummer, int $regel): RedirectResponse
    {
        $regel = $this->regel($nummer, $regel);

        $kopie = DB::transaction(function () use ($regel) {
            $regel->groep->regels()->where('volgorde', '>', $regel->volgorde)->increment('volgorde');
            $kopie = $regel->replicate(['gripp_id']);
            $kopie->volgorde = $regel->volgorde + 1;
            $kopie->save();

            return $kopie;
        });

        return $this->terug($nummer, 'regel-'.$kopie->id, 'Regel gedupliceerd.');
    }

    public function destroy(int $nummer, int $regel): RedirectResponse
    {
        $regel = $this->regel($nummer, $regel);
        $groep = $regel->groep;

        DB::transaction(function () use ($regel, $groep) {
            $regel->delete();
            $this->hernummer($groep->regels()->get());
        });

        return $this->terug($nummer, 'groep-'.$groep->id, 'Regel verwijderd.');
    }

    /** Kopie van de groep met al zijn regels, direct eronder. */
    public function dupliceerGroep(int $nummer, int $groep): RedirectResponse
    {
        $groep = $this->groep($nummer, $groep);

        $kopie = DB::transaction(function () use ($groep) {
            $groep->offerte->groepen()->where('volgorde', '>', $groep->volgorde)->increment('volgorde');
            $kopie = $groep->replicate(['gripp_id']);
            $kopie->volgorde = $groep->volgorde + 1;
            $kopie->save();
            foreach ($groep->regels as $regel) {
                $nieuw = $regel->replicate(['gripp_id']);
                $nieuw->offertegroep_id = $kopie->id;
                $nieuw->save();
            }

            return $kopie;
        });

        return $this->terug($nummer, 'groep-'.$kopie->id, 'Groep gedupliceerd.');
    }

    public function destroyGroep(int $nummer, int $groep): RedirectResponse
    {
        $groep = $this->groep($nummer, $groep);
        $offerte = $groep->offerte;

        DB::transaction(function () use ($groep, $offerte) {
            $groep->regels()->delete();
            $groep->delete();
            $this->hernummer($offerte->groepen()->get());
        });

        return $this->terug($nummer, null, 'Groep verwijderd.');
    }

    private function bewerkbare(int $nummer): Offerte
    {
        $offerte = Offerte::where('nummer', $nummer)->firstOrFail();
        abort_unless($offerte->isBewerkbaar(), 403, 'Offertes uit Gripp kun je niet wijzigen.');

        return $offerte;
    }

    private function groep(int $nummer, int $groepId): Offertegroep
    {
        return $this->bewerkbare($nummer)->groepen()->with('regels')->findOrFail($groepId);
    }

    private function regel(int $nummer, int $regelId): Offerteregel
    {
        $offerte = $this->bewerkbare($nummer);

        return Offerteregel::whereIn('offertegroep_id', $offerte->groepen()->select('id'))->findOrFail($regelId);
    }

    /** Volgorde weer 1, 2, 3 … */
    private function hernummer($items): void
    {
        foreach ($items->sortBy('volgorde')->values() as $i => $item) {
            if ($item->volgorde !== $i + 1) {
                $item->update(['volgorde' => $i + 1]);
            }
        }
    }

    private function terug(int $nummer, ?string $anker, string $melding): RedirectResponse
    {
        return redirect()->to(route('offertes.show', $nummer).($anker ? '#'.$anker : ''))->with('melding', $melding);
    }

    /** Eenheden voor de keuzelijst. */
    public static function eenheden(): array
    {
        return Eenheid::orderBy('naam')->pluck('naam')->all();
    }
}
