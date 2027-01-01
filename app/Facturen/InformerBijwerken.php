<?php

namespace App\Facturen;

use App\Informer\InformerClient;
use App\Models\Verkoopfactuur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Stap 7b: haalt facturen die de app in Informer zette terug: nummer (na versturen), datum, bedragen, regels
 * (Stefan kan in Informer nog iets aanpassen) en wat er betaald is. Een concept dat in Informer is verwijderd,
 * verdwijnt ook uit de app. Alleen lezen in Informer.
 */
class InformerBijwerken
{
    public function __construct(private readonly InformerClient $informer) {}

    /** @return array{bijgewerkt:int, verwijderd:int} */
    public function draai(?int $opdrachtId = null): array
    {
        $tellers = ['bijgewerkt' => 0, 'verwijderd' => 0];
        $facturen = Verkoopfactuur::where('bron', 'app')->whereNotNull('informer_id')
            ->when($opdrachtId, fn ($q) => $q->where('opdracht_id', $opdrachtId))
            // Concepten en alles wat nog niet (helemaal) betaald is.
            ->where(fn ($q) => $q->where('status', 'concept')->orWhere('open_cent', '!=', 0))
            ->get();

        foreach ($facturen as $factuur) {
            $gegevens = $this->informer->factuur((int) $factuur->informer_id);
            if ($gegevens === null) {
                if ($factuur->status === 'concept') {
                    DB::transaction(function () use ($factuur) {
                        $factuur->regels()->delete();
                        $factuur->delete();
                        // Geen factuur meer op de opdracht: terug uit het archief (dan staat hij weer bij Afgerond/Lopend).
                        $opdracht = $factuur->opdracht;
                        if ($opdracht?->gearchiveerd_op && ! Verkoopfactuur::where('opdracht_id', $opdracht->id)->exists()) {
                            $opdracht->update(['gearchiveerd_op' => null]);
                        }
                    });
                    $tellers['verwijderd']++;
                }

                continue;
            }
            $this->bewaar($factuur, $gegevens);
            $tellers['bijgewerkt']++;
        }

        return $tellers;
    }

    public function bewaar(Verkoopfactuur $factuur, array $f): void
    {
        $concept = filter_var($f['concept'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $cent = fn ($w) => (int) round(((float) $w) * 100);
        $t = $f['totals'] ?? [];
        $incl = $cent($t['incl_vat'] ?? $factuur->incl_cent / 100);
        $open = $concept ? 0 : (isset($t['open']) && $t['open'] !== null ? $cent($t['open']) : $incl - $cent($t['paid'] ?? 0));
        $nummer = trim((string) ($f['number'] ?? ''));

        DB::transaction(function () use ($factuur, $f, $t, $concept, $cent, $incl, $open, $nummer) {
            $factuur->update([
                'status' => $concept ? 'concept' : 'verzonden',
                // Het echte nummer pas na definitief maken; een concept heeft in Informer een voorlopig nummer.
                'nummer' => ! $concept && ctype_digit($nummer) ? (int) $nummer : null,
                'datum' => $f['invoice_date'] ?? $factuur->datum,
                'vervaldatum' => $this->datum($f['expiry_date'] ?? null) ?? $factuur->vervaldatum,
                'excl_cent' => $cent($t['excl_vat'] ?? $factuur->excl_cent / 100),
                'incl_cent' => $incl,
                'open_cent' => $open,
                'klantreferentie' => $f['reference'] ?? $factuur->klantreferentie,
                'contactpersoon_naam' => $f['contact_name'] ?? $factuur->contactpersoon_naam,
                'btw_verlegd' => ($f['vat_option'] ?? null) === 'shifted',
                'pdf_url' => self::link($f) ?? $factuur->pdf_url,
            ]);

            if (is_array($f['lines'] ?? null)) {
                $factuur->regels()->delete();
                foreach (array_values($f['lines']) as $i => $r) {
                    $info = filter_var($r['info'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $regels = explode("\n", (string) ($r['description'] ?? ''), 2);
                    $factuur->regels()->create([
                        'volgorde' => $i + 1, 'is_groep' => $info, 'naam' => trim($regels[0]), 'omschrijving' => trim($regels[1] ?? '') ?: null,
                        'aantal' => $info ? 0 : (float) ($r['qty'] ?? 0), 'eenheid' => null,
                        'prijs_cent' => $info ? 0 : $cent($r['amount'] ?? 0), 'korting_procent' => (float) ($r['discount'] ?? 0),
                        'btw_procent' => $info ? 0 : (float) ($r['vat']['percentage'] ?? ($factuur->btw_verlegd ? 0 : 21)), 'grootboek' => $factuur->btw_verlegd ? '8200' : '8000',
                    ]);
                }
            }
        });
    }

    /** Webadres van deze factuur in Informer (app.informer.eu/invoices/sales/<code>), hoe Informer het ook noemt. */
    public static function link(array $f): ?string
    {
        $gevonden = null;
        array_walk_recursive($f, function ($w) use (&$gevonden) {
            if ($gevonden === null && is_string($w) && preg_match('#^https://app\.informer\.eu/invoices/sales/[A-Za-z0-9]+#', $w)) {
                $gevonden = $w;
            }
        });
        if ($gevonden) {
            return $gevonden;
        }
        foreach (['hash', 'code', 'key', 'slug', 'public_id', 'uid', 'uuid', 'token'] as $veld) {
            if (isset($f[$veld]) && is_string($f[$veld]) && preg_match('/^[A-Za-z0-9]{4,40}$/', $f[$veld])) {
                return rtrim(config('informer.scherm'), '/').'/'.$f[$veld];
            }
        }
        // Alleen de veldnamen in het logboek (geen gegevens), zodat we zien hoe Informer het adres noemt.
        Log::warning('Informer-factuur zonder webadres; velden: '.implode(', ', array_keys($f)));

        return null;
    }

    private function datum(?string $d): ?string
    {
        return $d && ! str_starts_with($d, '0000') ? $d : null;
    }
}
