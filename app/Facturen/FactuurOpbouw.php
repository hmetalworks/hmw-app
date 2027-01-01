<?php

namespace App\Facturen;

use App\Models\Offertegroep;
use App\Models\Opdracht;
use App\Support\Bedrag;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Factuur uit een opdracht, gerekend zoals Informer rekent: elke regel afgerond op centen (aantal × prijs − korting),
 * het aantal op 2 decimalen. Zo is het bedrag in de app gelijk aan de factuur in Informer.
 *
 * Opties tellen niet mee. Groep met "Regels tonen aan klant" uit (meestal): één regel met het groepstotaal.
 * Aan: de groep als kop (tekst) en de losse regels zonder lege.
 */
final class FactuurOpbouw
{
    /** @var list<array{soort: string, omschrijving: string, aantal: ?string, eenheid: ?string, prijs_cent: ?int, korting: float, totaal_cent: ?int}> */
    public array $regels = [];

    public function __construct(public readonly Opdracht $opdracht, public readonly bool $btwVerlegd)
    {
        $opdracht->loadMissing('groepen.regels');
        foreach ($opdracht->groepen as $i => $groep) {
            if (! $groep->is_optie) {
                $this->groep($groep, $i);
            }
        }
        // Bovenaan een tekstregel met onderwerp en ons opdrachtnummer (Opmerking komt in het sjabloon achterop).
        if ($this->regels !== []) {
            array_unshift($this->regels, ['soort' => 'groep', 'omschrijving' => $this->kopregel(), 'aantal' => null, 'eenheid' => null,
                'prijs_cent' => null, 'korting' => 0.0, 'totaal_cent' => null]);
        }
    }

    public function kopregel(): string
    {
        $onderwerp = trim((string) $this->opdracht->onderwerp);

        return $onderwerp !== '' ? $onderwerp.' · opdracht '.$this->opdracht->nummer : 'Opdracht '.$this->opdracht->nummer;
    }

    /** Grootboek waar de omzet op komt: 8000 (21%) of 8200 (btw verlegd, 0%). */
    public function grootboek(): string
    {
        return $this->btwVerlegd ? '8200' : '8000';
    }

    public static function voor(Opdracht $opdracht, ?bool $btwVerlegd = null): self
    {
        return new self($opdracht, $btwVerlegd ?? (bool) $opdracht->relatie?->btw_verlegd);
    }

    private function groep(Offertegroep $groep, int $i): void
    {
        $kop = trim(($groep->naam ?: 'Groep '.$groep->letter($i))."\n".($groep->omschrijving ?? ''));
        $regels = $groep->regels->reject->isLeeg()->filter(fn ($r) => $r->totaalCent() !== 0);
        if ($regels->isEmpty()) {
            return;
        }

        if (! $groep->regels_tonen) {
            $totaal = $groep->regels->sum->totaalCent();
            $aantal = self::aantal((string) $groep->aantal) ?: '1';
            $prijs = BigDecimal::of($totaal)->dividedBy(BigDecimal::of($aantal), 0, RoundingMode::HalfUp)->toInt();
            if (self::regelTotaal($aantal, $prijs, 0) !== $totaal) {
                // 17 × € 941,79 ≠ € 16.010,38: dan 1 × het groepstotaal, met het aantal in de omschrijving (bedrag zoals op de offerte).
                $kop = Bedrag::getal($aantal).' stuks – '.$kop;
                [$aantal, $prijs] = ['1.00', $totaal];
            }
            $this->regels[] = ['soort' => 'regel', 'omschrijving' => $kop, 'aantal' => $aantal, 'eenheid' => null,
                'prijs_cent' => $prijs, 'korting' => 0.0, 'totaal_cent' => $totaal];

            return;
        }

        $this->regels[] = ['soort' => 'groep', 'omschrijving' => $kop, 'aantal' => null, 'eenheid' => null, 'prijs_cent' => null, 'korting' => 0.0, 'totaal_cent' => null];
        foreach ($regels as $r) {
            $aantal = self::aantal((string) $r->aantal);
            $korting = (float) $r->korting_procent;
            $this->regels[] = ['soort' => 'regel', 'omschrijving' => trim(($r->product_naam ?? '')."\n".($r->omschrijving ?? '')),
                'aantal' => $aantal, 'eenheid' => $r->eenheid, 'prijs_cent' => (int) $r->verkoopprijs_cent, 'korting' => $korting,
                'totaal_cent' => self::regelTotaal($aantal, (int) $r->verkoopprijs_cent, $korting)];
        }
    }

    /** Informer rekent met 2 decimalen in het aantal. */
    public static function aantal(string $aantal): string
    {
        $tekst = (string) BigDecimal::of($aantal)->toScale(2, RoundingMode::HalfUp);

        return $tekst === '0.00' ? '' : $tekst;
    }

    /** aantal × prijs × (1 − korting%), één keer afgerond op de cent (zoals Informer). */
    public static function regelTotaal(string $aantal, int $prijsCent, float $korting): int
    {
        return BigDecimal::of($aantal)->multipliedBy($prijsCent)
            ->multipliedBy(BigDecimal::of(100)->minus(BigDecimal::of((string) $korting)))
            ->dividedBy(100, 0, RoundingMode::HalfUp)->toInt();
    }

    /** @return array{excl: int, btw: int, incl: int} */
    public function totalen(): array
    {
        $excl = array_sum(array_map(fn ($r) => $r['totaal_cent'] ?? 0, $this->regels));
        $btw = $this->btwVerlegd ? 0 : BigDecimal::of($excl)->multipliedBy(21)->dividedBy(100, 0, RoundingMode::HalfUp)->toInt();

        return ['excl' => $excl, 'btw' => $btw, 'incl' => $excl + $btw];
    }

    /** Wat Informer nodig heeft voor de conceptfactuur. */
    public function voorInformer(int $relatieId, string $datum): array
    {
        $o = $this->opdracht;
        $dagen = (int) ($o->relatie?->betaaltermijn_dagen ?? 30);
        $regel = fn (array $r) => ['description' => $r['omschrijving'], 'qty' => $r['aantal'] ?? '0',
            'amount' => number_format(($r['prijs_cent'] ?? 0) / 100, 2, '.', ''), 'discount' => number_format($r['korting'], 2, '.', ''),
            'vat_id' => (int) config($this->btwVerlegd ? 'informer.btw_verlegd_id' : 'informer.btw_id'),
            'ledger_id' => (int) config($this->btwVerlegd ? 'informer.grootboek_verlegd_id' : 'informer.grootboek_id'), 'product_id' => 0, 'costs_id' => 0];

        // Informer wil elk veld meekrijgen, ook als het leeg is.
        return [
            'relation_id' => $relatieId,
            'invoice_date' => $datum,
            'vat_option' => $this->btwVerlegd ? 'shifted' : 'excl',
            'payment_condition_id' => (int) (config('informer.betaalcondities')[$dagen] ?? config('informer.betaalconditie_standaard')),
            'currency_id' => (int) config('informer.valuta_id'),
            'template_id' => (int) config('informer.sjabloon_id'),
            'reference' => (string) $o->klantreferentie,
            'contact_name' => (string) $o->contactpersoon_naam,
            'comment' => '',
            // Groepkop als tekstregel (zonder bedrag).
            'lines' => array_map(fn ($r) => $r['soort'] === 'groep' ? ['info' => true] + $regel($r) : $regel($r), $this->regels),
        ];
    }
}
