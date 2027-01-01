<?php

namespace App\Facturen;

use App\Informer\InformerClient;
use App\Informer\InformerFout;
use App\Models\Inkoopfactuur;
use App\Models\Relatie;
use Illuminate\Support\Facades\DB;

/**
 * Stap 8c: inkoopfacturen die in Informer zijn ingeboekt, in de app zetten (naast het Gripp-archief), met regels,
 * grootboek en wat er nog open staat. Alleen lezen in Informer. De PDF blijft in Informer ("Open in Informer").
 * Informer noemt velden niet overal hetzelfde; daarom wordt op een paar namen gezocht.
 */
class InformerInkoop
{
    private const INCL = ['totals.incl_vat', 'total_incl_vat', 'total_price_incl_tax', 'amount_incl_vat', 'total', 'amount'];

    /** @var array<int, array{0: string, 1: string}>|null */
    private ?array $grootboeken = null;

    /** @var array<int, ?string> */
    private array $namen = [];

    public function __construct(private readonly InformerClient $informer) {}

    /** @return array{nieuw:int, bijgewerkt:int} */
    public function draai(): array
    {
        $t = ['nieuw' => 0, 'bijgewerkt' => 0];
        foreach ($this->informer->inkoopfacturen() as $id => $samenvatting) {
            $bestaand = Inkoopfactuur::where('informer_id', $id)->first();
            // Regels alleen opnieuw ophalen als de factuur nieuw is of de bedragen veranderd zijn.
            // Staan er geen bedragen in de lijst, dan alleen facturen die nog open staan opnieuw bekijken.
            $bedrag = self::veld($samenvatting, self::INCL);
            $incl = self::cent($bedrag);
            $ongewijzigd = $bedrag !== null
                ? $bestaand?->incl_cent === $incl && $bestaand->open_cent === self::open($samenvatting, $incl)
                : $bestaand?->open_cent === 0;
            if ($bestaand && $ongewijzigd && $bestaand->regels()->exists()) {
                continue;
            }
            $volledig = $this->informer->inkoopfactuur($id) ?? $samenvatting;
            $this->bewaar($id, $volledig + $samenvatting);
            $t[$bestaand ? 'bijgewerkt' : 'nieuw']++;
        }

        return $t;
    }

    public function bewaar(int $id, array $f): Inkoopfactuur
    {
        $relatieId = (int) self::veld($f, ['relation_id', 'relation.id', 'supplier_id']);
        $relatie = $relatieId ? Relatie::where('informer_id', $relatieId)->first() : null;
        $naam = self::veld($f, ['relation_name', 'relation.name', 'relation.company_name', 'company_name', 'supplier_name', 'name']);
        if (! $naam && ! $relatie && $relatieId) {
            $naam = $this->namen[$relatieId] ??= $this->informer->relatieNaam($relatieId);
        }
        $relatie ??= $naam ? Relatie::where('naam', $naam)->first() : null;

        $incl = self::cent(self::veld($f, self::INCL));
        $excl = self::veld($f, ['totals.excl_vat', 'total_excl_vat', 'total_price_excl_tax', 'amount_excl_vat']);
        $regels = array_values(array_filter((array) self::veld($f, ['lines', 'invoice_lines', 'rules']), 'is_array'));

        return DB::transaction(function () use ($id, $f, $relatie, $naam, $incl, $excl, $regels) {
            $factuur = Inkoopfactuur::updateOrCreate(['informer_id' => $id], [
                'bron' => 'informer',
                'nummer' => self::tekst(self::veld($f, ['invoice_number', 'number', 'supplier_invoice_number', 'reference'])),
                'boekstuk' => is_numeric($b = self::veld($f, ['entry_number', 'booking_number', 'bookingnumber'])) ? (int) $b : null,
                'datum' => self::datum(self::veld($f, ['invoice_date', 'date'])) ?? today()->toDateString(),
                'vervaldatum' => self::datum(self::veld($f, ['expiry_date', 'due_date'])),
                'relatie_id' => $relatie?->id,
                'relatie_naam' => $relatie?->naam ?? self::tekst($naam),
                'onderwerp' => self::tekst(self::veld($f, ['description', 'subject', 'comment'])),
                'fase' => self::tekst(self::veld($f, ['status'])),
                'excl_cent' => $excl !== null ? self::cent($excl) : array_sum(array_map(fn ($r) => (int) round(((float) ($r['qty'] ?? 1)) * self::cent($r['amount'] ?? 0)), $regels)),
                'incl_cent' => $incl,
                'open_cent' => self::open($f, $incl),
                'informer_url' => self::link($f),
            ]);

            $factuur->regels()->delete();
            foreach ($regels as $i => $r) {
                $ledgerId = (int) self::veld($r, ['ledger_id', 'ledger.id']);
                [$nummer, $grootboekNaam] = $ledgerId ? ($this->grootboek($ledgerId) ?? ['', '']) : ['', ''];
                $nummer = self::tekst(self::veld($r, ['ledger_number', 'ledger.number'])) ?? $nummer;
                $tekst = explode("\n", (string) self::veld($r, ['description', 'name']), 2);
                $factuur->regels()->create([
                    'volgorde' => $i + 1,
                    'naam' => self::tekst($tekst[0]),
                    'omschrijving' => self::tekst($tekst[1] ?? null),
                    'aantal' => (float) (self::veld($r, ['qty', 'quantity', 'amount_qty']) ?? 1),
                    'prijs_cent' => self::cent(self::veld($r, ['amount', 'price', 'price_excl_vat'])),
                    'korting_procent' => (float) (self::veld($r, ['discount']) ?? 0),
                    'btw_procent' => (float) (self::veld($r, ['vat.percentage', 'vat_percentage', 'vat_rate']) ?? 21),
                    'grootboek' => $nummer ?: null,
                    'grootboek_naam' => self::tekst($grootboekNaam) ?? self::tekst(self::veld($r, ['ledger_description', 'ledger.description', 'ledger.name'])),
                ]);
            }

            return $factuur;
        });
    }

    /** Webadres in Informer (app.informer.eu/...purchase...), als Informer het meegeeft. */
    public static function link(array $f): ?string
    {
        $gevonden = null;
        array_walk_recursive($f, function ($w) use (&$gevonden) {
            if ($gevonden === null && is_string($w) && preg_match('#^https://app\.informer\.eu/\S*purchase\S*#', $w)) {
                $gevonden = $w;
            }
        });

        return $gevonden;
    }

    private function grootboek(int $id): ?array
    {
        try {
            $this->grootboeken ??= $this->informer->grootboeken();
        } catch (InformerFout) {
            $this->grootboeken = [];
        }

        return $this->grootboeken[$id] ?? null;
    }

    private static function open(array $f, int $incl): int
    {
        $open = self::veld($f, ['totals.open', 'open', 'open_amount', 'amount_open', 'outstanding']);
        if ($open !== null) {
            return self::cent($open);
        }
        $betaald = self::veld($f, ['totals.paid', 'paid', 'amount_paid']);

        return $betaald !== null ? $incl - self::cent($betaald) : $incl;
    }

    /** Eerste gevulde waarde van een paar mogelijke veldnamen (met punt voor dieper: totals.incl_vat). */
    private static function veld(array $f, array $namen): mixed
    {
        foreach ($namen as $naam) {
            $w = data_get($f, $naam);
            if ($w !== null && $w !== '') {
                return $w;
            }
        }

        return null;
    }

    private static function cent(mixed $w): int
    {
        return is_numeric($w) ? (int) round(((float) $w) * 100) : 0;
    }

    private static function tekst(mixed $w): ?string
    {
        $w = is_scalar($w) ? trim((string) $w) : '';

        return $w === '' ? null : $w;
    }

    private static function datum(mixed $d): ?string
    {
        return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}/', $d) && ! str_starts_with($d, '0000') ? substr($d, 0, 10) : null;
    }
}
