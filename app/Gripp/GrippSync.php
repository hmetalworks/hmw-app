<?php

namespace App\Gripp;

use App\Enums\Aanhef;
use App\Enums\DebetCredit;
use App\Enums\FactuurVia;
use App\Enums\GrootboekSoort;
use App\Enums\OfferteStatus;
use App\Enums\RelatieSoort;
use App\Models\BtwTarief;
use App\Models\Contactpersoon;
use App\Models\Eenheid;
use App\Models\GrippUur;
use App\Models\Grootboekrekening;
use App\Models\Inkoopfactuur;
use App\Models\Offerte;
use App\Models\Offertegroep;
use App\Models\Offerteregel;
use App\Models\Opdracht;
use App\Models\Pakket;
use App\Models\Pakketregel;
use App\Models\Product;
use App\Models\Relatie;
use App\Models\Verkoopfactuur;
use App\Support\Bedrag;
use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Haalt basisgegevens uit Gripp naar de app (alleen lezen, één kant op).
 * Gripp is leidend tot de overstap: wijzigingen in Gripp overschrijven de app.
 */
class GrippSync
{
    public const ONDERDELEN = ['grootboek', 'producten', 'pakketten', 'relaties', 'contactpersonen', 'offertes', 'opdrachten', 'uren', 'verkoopfacturen', 'inkoopfacturen'];

    /** Offertes met al hun regels zijn groot: minder per verzoek. */
    private const OFFERTES_PER_PAGINA = 50;

    /** Marge bij "sinds de vorige keer", tegen klokverschil. */
    private const MARGE_MINUTEN = 10;

    /** @var array<string, array{nieuw: int, bijgewerkt: int, overgeslagen: int, meldingen: list<string>}> */
    private array $tellers = [];

    /** @var list<array<string, mixed>>|null pakketten uit Gripp, één keer opgehaald per run */
    private ?array $grippPakketten = null;

    /** @param  (callable(string): void)|null  $voortgang  meldt waar de sync mee bezig is */
    public function __construct(
        private readonly GrippClient $gripp,
        private $voortgang = null,
    ) {}

    /**
     * @param  list<string>  $onderdelen
     * @return array<string, array{nieuw: int, bijgewerkt: int, overgeslagen: int, meldingen: list<string>}>
     */
    public function draai(array $onderdelen = self::ONDERDELEN, bool $alles = false): array
    {
        // Vaste volgorde: producten hebben grootboek nodig, pakketten producten, contactpersonen relaties.
        foreach (self::ONDERDELEN as $onderdeel) {
            if (! in_array($onderdeel, $onderdelen, true)) {
                continue;
            }
            if ($this->voortgang) {
                ($this->voortgang)(ucfirst($onderdeel).' ophalen…');
            }
            $this->tellers[$onderdeel] = ['nieuw' => 0, 'bijgewerkt' => 0, 'overgeslagen' => 0, 'meldingen' => []];
            $start = now();
            $vanaf = $alles ? null : $this->vanaf($onderdeel);

            match ($onderdeel) {
                'grootboek' => $this->grootboek(),
                'producten' => $this->producten($vanaf),
                'pakketten' => $this->pakketten(),
                'relaties' => $this->relaties($vanaf),
                'contactpersonen' => $this->contactpersonen($vanaf),
                'offertes' => $this->offertes($vanaf),
                'opdrachten' => $this->opdrachten($vanaf),
                'uren' => $this->uren($vanaf),
                'verkoopfacturen' => $this->verkoopfacturen($vanaf),
                'inkoopfacturen' => $this->inkoopfacturen($vanaf),
            };

            $this->bewaarStatus($onderdeel, $start);
        }

        return $this->tellers;
    }

    // ---------------------------------------------------------------- onderdelen

    private function grootboek(): void
    {
        foreach ($this->gripp->alles('ledger') as $r) {
            $this->bewaar(Grootboekrekening::class, 'grootboek', $r['id'], [
                'nummer' => (string) $r['number'],
                'naam' => $this->tekst($r['name']) ?? (string) $r['number'],
                'soort' => ($r['type']['id'] ?? 1) == 2 ? GrootboekSoort::Balans : GrootboekSoort::Resultaat,
                'debet_credit' => ($r['debitcredit']['id'] ?? 1) == 2 ? DebetCredit::Credit : DebetCredit::Debet,
                'categorie' => $this->tekst($r['categorie']['searchname'] ?? null),
                'actief' => (bool) ($r['active'] ?? true),
            ]);
        }
    }

    /**
     * Producten: alles wat in een actief pakket zit of sinds 2026 op een offerte/opdracht staat,
     * plus producten die al in de app staan en in Gripp gewijzigd zijn.
     */
    private function producten(?CarbonInterface $vanaf): void
    {
        $ids = [];

        foreach ($this->grippPakketten() as $pakket) {
            if (empty($pakket['archived'])) {
                foreach ($pakket['packetlines'] ?? [] as $regel) {
                    if (isset($regel['product']['id'])) {
                        $ids[$regel['product']['id']] = true;
                    }
                }
            }
        }

        $gebruiktSinds = $vanaf ?? now()->parse(config('gripp.producten_gebruikt_sinds'));
        foreach ($this->gripp->alles('offerprojectline', [$this->filter('offerprojectline.createdon', 'greaterequals', $gebruiktSinds)]) as $regel) {
            if (isset($regel['product']['id']) && ($regel['product']['discr'] ?? '') !== 'dummyproduct') {
                $ids[$regel['product']['id']] = true;
            }
        }

        if ($vanaf) {
            $bekend = Product::whereNotNull('gripp_id')->pluck('gripp_id')->flip();
            foreach ($this->gewijzigdSinds('product', $vanaf) as $r) {
                if (isset($bekend[$r['id']])) {
                    $ids[$r['id']] = true;
                }
            }
        }

        foreach (array_chunk(array_keys($ids), 200) as $groep) {
            foreach ($this->gripp->alles('product', [$this->filter('product.id', 'in', $groep)]) as $r) {
                $this->product($r);
            }
        }
    }

    private function product(array $r): void
    {
        if (($r['discr'] ?? '') === 'dummyproduct') {
            return;
        }

        $this->bewaar(Product::class, 'producten', $r['id'], [
            'nummer' => (int) $r['number'],
            'naam' => $this->tekst($r['name']) ?? 'Product '.$r['number'],
            'omschrijving' => $this->platteTekst($r['description'] ?? null),
            'eenheid_id' => $this->eenheid($r['unit'] ?? null)->id,
            'verkoopprijs_cent' => $this->centen($r['sellingprice'] ?? 0),
            'inkoopprijs_cent' => $this->centen($r['buyingprice'] ?? 0),
            'btw_tarief_id' => $this->btw($r['vat'] ?? null)->id,
            'grootboekrekening_id' => isset($r['ledger']['id'])
                ? Grootboekrekening::where('gripp_id', $r['ledger']['id'])->value('id')
                : null,
            'interne_notitie' => $this->tekst($r['internalnote'] ?? null),
            'gearchiveerd' => (bool) ($r['archived'] ?? false),
        ]);
    }

    /** Pakketten (klein aantal): elke keer allemaal, regels worden vervangen. */
    private function pakketten(): void
    {
        foreach ($this->grippPakketten() as $r) {
            $bestaat = Pakket::where('gripp_id', $r['id'])->exists();
            if (! empty($r['archived']) && ! $bestaat) {
                continue; // gearchiveerde pakketten niet nieuw overnemen
            }

            DB::transaction(function () use ($r) {
                $pakket = $this->bewaar(Pakket::class, 'pakketten', $r['id'], [
                    'nummer' => (int) $r['number'],
                    'naam' => $this->tekst($r['name']) ?? 'Pakket '.$r['number'],
                    'omschrijving' => $this->platteTekst($r['description'] ?? null),
                    'interne_notitie' => $this->tekst($r['internalnote'] ?? null),
                    'eenheid_id' => isset($r['unit']['id']) ? $this->eenheid($r['unit'])->id : null,
                    'details_verbergen' => (bool) ($r['hidedetails'] ?? false),
                    'gearchiveerd' => (bool) ($r['archived'] ?? false),
                ]);

                Pakketregel::where('pakket_id', $pakket->id)->delete();
                $regels = $r['packetlines'] ?? [];
                usort($regels, fn ($a, $b) => ($a['_ordering'] ?? 0) <=> ($b['_ordering'] ?? 0));

                foreach ($regels as $i => $regel) {
                    $product = Product::where('gripp_id', $regel['product']['id'] ?? 0)->first();
                    if (! $product) {
                        $this->melding('pakketten', "Pakket {$r['number']}: regel zonder bekend product overgeslagen ({$this->tekst($regel['product']['searchname'] ?? null)}).");

                        continue;
                    }
                    $pakket->regels()->create([
                        'volgorde' => $i + 1,
                        'product_id' => $product->id,
                        'omschrijving' => $this->platteTekst($regel['description'] ?? null),
                        'aantal' => number_format((float) ($regel['amount'] ?? 0), 2, '.', ''),
                        'eenheid_id' => isset($regel['unit']['id']) ? $this->eenheid($regel['unit'])->id : $product->eenheid_id,
                        'verkoopprijs_cent' => $this->centen($regel['sellingprice'] ?? 0),
                        'inkoopprijs_cent' => $this->centen($regel['buyingprice'] ?? 0),
                        'korting_procent' => number_format((float) ($regel['discount'] ?? 0), 2, '.', ''),
                        'gripp_id' => $regel['id'] ?? null,
                    ]);
                }
            });
        }
    }

    private function relaties(?CarbonInterface $vanaf): void
    {
        foreach ($this->gewijzigdSinds('company', $vanaf) as $r) {
            $this->relatie($r);
        }
    }

    private function relatie(array $r): void
    {
        $notities = array_filter([$this->tekst($r['notes'] ?? null)]);

        $land = $this->land($r['visitingaddress_country'] ?? null, $notities);
        $velden = [
            'soort' => ($r['relationtype']['id'] ?? 1) == 2 ? RelatieSoort::Particulier : RelatieSoort::Bedrijf,
            'naam' => $this->tekst($r['companyname'] ?? null) ?? 'Relatie '.$r['id'],
            'statutaire_naam' => $this->tekst($r['legalname'] ?? null),
            'aanhef' => $this->aanhef($r['salutation'] ?? null),
            'voornaam' => $this->tekst($r['firstname'] ?? null),
            'tussenvoegsel' => $this->tekst($r['infix'] ?? null),
            'achternaam' => $this->tekst($r['lastname'] ?? null),
            'straat' => $this->tekst($r['visitingaddress_street'] ?? null),
            'huisnummer' => $this->tekst($r['visitingaddress_streetnumber'] ?? null),
            'postcode' => $this->tekst($r['visitingaddress_zipcode'] ?? null),
            'plaats' => $this->tekst($r['visitingaddress_city'] ?? null),
            'land' => $land,
            'factuur_via' => ($r['invoicesendby']['id'] ?? 2) == 1 ? FactuurVia::Post : FactuurVia::Email,
            'factuur_email' => $this->tekst($r['invoiceemail'] ?? null),
            'kvk_nummer' => $this->tekst($r['cocnumber'] ?? null),
            'btw_nummer' => $this->tekst($r['vatnumber'] ?? null),
            'iban' => $this->tekst($r['bankaccount'] ?? null),
            'iban_tenaamstelling' => $this->tekst($r['bankascription'] ?? null),
            'bic' => $this->tekst($r['bic'] ?? null),
            'telefoon' => $this->tekst($r['phone'] ?? null),
            'mobiel' => $this->tekst($r['mobile'] ?? null),
            'email' => $this->tekst($r['email'] ?? null),
            'website' => $this->tekst($r['website'] ?? null),
            'betaaltermijn_dagen' => $r['termofpayment'] ?? null,
            'betaaltermijn_inkoop_dagen' => $r['termofpayment_purchaseinvoice'] ?? null,
            'actief' => (bool) ($r['active'] ?? true),
        ];

        foreach ($r['companyroles'] ?? [] as $rol) {
            match ((int) ($rol['id'] ?? 0)) {
                2 => $velden['is_klant'] = true,
                3 => $velden['is_leverancier'] = true,
                1, 4 => $velden['is_prospect'] = true,
                default => null,
            };
        }
        $velden += ['is_klant' => false, 'is_leverancier' => false, 'is_prospect' => false];

        $velden += $this->factuuradres($r, $land, $notities);

        // Klantnummer dubbel in Gripp: de oudste relatie houdt het nummer.
        $nummer = $r['customernumber'] ?? null;
        // Ook een relatie die in de app is aangemaakt (geen gripp_id) houdt haar nummer.
        if ($nummer !== null && Relatie::where('klantnummer', $nummer)
            ->where(fn ($q) => $q->whereNull('gripp_id')->orWhere('gripp_id', '!=', $r['id']))->exists()) {
            $notities[] = "Let op: klantnummer {$nummer} is al in gebruik bij een andere relatie (in Gripp of in de app).";
            $this->melding('relaties', "Klantnummer {$nummer} al in gebruik ({$velden['naam']}).");
            $nummer = null;
        }
        $velden['klantnummer'] = $nummer;
        $velden['notitie'] = $notities ? implode("\n", $notities) : null;

        $this->bewaar(Relatie::class, 'relaties', $r['id'], $velden, alleenNieuw: true);
    }

    /** Apart factuuradres: als Gripp het zo instelt, of als het postadres afwijkt (meestal een postbus). */
    private function factuuradres(array $r, string $land, array &$notities): array
    {
        $leeg = ['factuuradres_apart' => false, 'factuur_tav' => null, 'factuur_straat' => null,
            'factuur_huisnummer' => null, 'factuur_postcode' => null, 'factuur_plaats' => null, 'factuur_land' => null];

        if (($r['invoicesendto']['id'] ?? 1) == 3) {
            return [
                'factuuradres_apart' => true,
                'factuur_tav' => $this->tekst($r['invoiceaddress_attn'] ?? null) ?? $this->tekst($r['invoiceaddress_companyname'] ?? null),
                'factuur_straat' => $this->tekst($r['invoiceaddress_street'] ?? null),
                'factuur_huisnummer' => $this->tekst($r['invoiceaddress_streetnumber'] ?? null),
                'factuur_postcode' => $this->tekst($r['invoiceaddress_zipcode'] ?? null),
                'factuur_plaats' => $this->tekst($r['invoiceaddress_city'] ?? null),
                'factuur_land' => $this->land($r['invoiceaddress_country'] ?? null, $notities, $land),
            ];
        }

        $schoon = fn ($s) => preg_replace('/\s+/', '', mb_strtolower((string) $s));
        $wijktAf = ($r['postaddress']['id'] ?? 1) == 2
            && $this->tekst($r['postaddress_street'] ?? null) !== null
            && ($schoon($r['postaddress_street']) !== $schoon($r['visitingaddress_street'] ?? '')
                || $schoon($r['postaddress_zipcode'] ?? '') !== $schoon($r['visitingaddress_zipcode'] ?? ''));

        if (! $wijktAf) {
            return $leeg;
        }

        return [
            'factuuradres_apart' => true,
            'factuur_tav' => null,
            'factuur_straat' => $this->tekst($r['postaddress_street']),
            'factuur_huisnummer' => $this->tekst($r['postaddress_streetnumber'] ?? null),
            'factuur_postcode' => $this->tekst($r['postaddress_zipcode'] ?? null),
            'factuur_plaats' => $this->tekst($r['postaddress_city'] ?? null),
            'factuur_land' => $this->land($r['postaddress_country'] ?? null, $notities, $land),
        ];
    }

    private function contactpersonen(?CarbonInterface $vanaf): void
    {
        foreach ($this->gewijzigdSinds('contact', $vanaf) as $r) {
            $relatieId = Relatie::where('gripp_id', $r['company']['id'] ?? 0)->value('id');
            if (! $relatieId) {
                $this->tellers['contactpersonen']['overgeslagen']++;

                continue;
            }

            $this->bewaarNieuw(Contactpersoon::class, 'contactpersonen', $r['id'], [
                'relatie_id' => $relatieId,
                'aanhef' => $this->aanhef($r['salutation'] ?? null),
                'voornaam' => $this->tekst($r['firstname'] ?? null),
                'tussenvoegsel' => $this->tekst($r['infix'] ?? null),
                'achternaam' => $this->tekst($r['lastname'] ?? null),
                'functie' => $this->tekst($r['function'] ?? null),
                'afdeling' => $this->tekst($r['department'] ?? null),
                'email' => $this->tekst($r['email'] ?? null),
                'telefoon' => $this->tekst($r['phone'] ?? null),
                'mobiel' => $this->tekst($r['mobile'] ?? null),
                'tonen_op_relatiekaart' => (bool) ($r['showoncompanycard'] ?? false),
                'actief' => (bool) ($r['active'] ?? true),
            ]);
        }
    }

    /**
     * Offertes van alle jaren, met groepen en regels (als kopie). Regels worden per offerte vervangen.
     * In Gripp staan de regels als totaal voor de groep; het groepsaantal is daar alleen informatie.
     */
    private function offertes(?CarbonInterface $vanaf): void
    {
        foreach ($this->gewijzigdSinds('offer', $vanaf, self::OFFERTES_PER_PAGINA) as $r) {
            DB::transaction(fn () => $this->offerte($r));
        }
    }

    private function offerte(array $r): void
    {
        $relatie = isset($r['company']['id']) ? Relatie::where('gripp_id', $r['company']['id'])->first() : null;
        $contact = isset($r['contact']['id']) ? Contactpersoon::where('gripp_id', $r['contact']['id'])->first() : null;

        $offerte = $this->bewaar(Offerte::class, 'offertes', $r['id'], [
            'nummer' => (int) $r['number'],
            'relatie_id' => $relatie?->id,
            'relatie_naam' => $relatie?->naam ?? $this->tekst($r['company']['searchname'] ?? null),
            'contactpersoon_id' => $contact?->id,
            'contactpersoon_naam' => $contact?->volledigeNaam() ?: $this->zonderBedrijf($r['contact']['searchname'] ?? null),
            'onderwerp' => $this->tekst($r['name'] ?? null) ?? $this->tekst($r['subject'] ?? null) ?? 'Offerte '.$r['number'],
            'klantreferentie' => $this->tekst($r['clientreference'] ?? null),
            'datum' => substr((string) ($r['date']['date'] ?? $r['createdon']['date'] ?? now()), 0, 10),
            'geldig_dagen' => preg_match('/(\d+)\s*dag/i', (string) ($r['validity']['searchname'] ?? ''), $m) ? (int) $m[1] : 30,
            'status' => $this->offerteStatus($r),
            'omschrijving' => $this->platteTekst($r['description'] ?? null),
            'gripp_totaal_excl_cent' => isset($r['totalexclvat']) ? $this->centen($r['totalexclvat']) : null,
            'gripp_totaal_incl_cent' => isset($r['totalinclvat']) ? $this->centen($r['totalinclvat']) : null,
            'gripp_status' => $this->tekst($r['status']['searchname'] ?? null),
        ]);

        $this->groepenOpbouwen('offerte_id', $offerte->id, $r['offerlines'] ?? [], 'Offerte '.$offerte->nummer);
    }

    /**
     * Opdrachten uit Gripp (stap 3/6): de open opdrachten, en daarna alles wat aangemaakt of gewijzigd is
     * (dan wordt ook een gearchiveerde bijgewerkt). Alleen inzien: groepen en regels zoals in Gripp.
     * Wat in de app hoort (geklokt, gereed, medewerkers, planning) blijft staan.
     */
    private function opdrachten(?CarbonInterface $vanaf): void
    {
        $rijen = $vanaf === null
            ? $this->gripp->alles('project', [$this->filter('project.archived', 'equals', false)], self::OFFERTES_PER_PAGINA)
            : $this->gewijzigdSinds('project', $vanaf, self::OFFERTES_PER_PAGINA);
        foreach ($rijen as $r) {
            DB::transaction(fn () => $this->opdracht($r));
        }
    }

    private function opdracht(array $r): void
    {
        $relatie = isset($r['company']['id']) ? Relatie::where('gripp_id', $r['company']['id'])->first() : null;
        $contact = isset($r['contact']['id']) ? Contactpersoon::where('gripp_id', $r['contact']['id'])->first() : null;
        $datum = fn (?array $d) => isset($d['date']) ? substr((string) $d['date'], 0, 10) : null;
        $gearchiveerd = ! empty($r['archived']) ? ($datum($r['archivedon'] ?? null) ?? now()->toDateString()) : null;

        $opdracht = Opdracht::where('gripp_id', $r['id'])->first();
        $velden = [
            'nummer' => (int) $r['number'],
            'relatie_id' => $relatie?->id,
            'relatie_naam' => $relatie?->naam ?? $this->tekst($r['company']['searchname'] ?? null),
            'contactpersoon_id' => $contact?->id,
            'contactpersoon_naam' => $contact?->volledigeNaam() ?: $this->zonderBedrijf($r['contact']['searchname'] ?? null),
            'onderwerp' => $this->tekst($r['name'] ?? null) ?? 'Opdracht '.$r['number'],
            'klantreferentie' => $this->tekst($r['clientreference'] ?? null),
            'datum' => $datum($r['startdate'] ?? null) ?? $datum($r['createdon'] ?? null) ?? now()->toDateString(),
            // In Gripp staat de leverdatum meestal in "Leverdatum" (deliverydate), soms in "Deadline".
            'leverdatum' => $datum($r['deliverydate'] ?? null) ?? $datum($r['deadline'] ?? null),
            'omschrijving' => $this->platteTekst($r['description'] ?? null),
            // Datum blijft staan als het al gearchiveerd was (anders telt elke run als wijziging).
            // In de app gearchiveerd blijft gearchiveerd (ook als Gripp hem nog open heeft).
            'gearchiveerd_op' => $gearchiveerd === null ? $opdracht?->gearchiveerd_op : ($opdracht?->gearchiveerd_op?->toDateString() === $gearchiveerd ? $opdracht->gearchiveerd_op : $gearchiveerd),
        ];
        // In de app gewijzigde leverdatum wint van Gripp (Stefan, 27-12-2026).
        if ($opdracht?->leverdatum_in_app) {
            unset($velden['leverdatum']);
        }
        $this->bewaar(Opdracht::class, 'opdrachten', $r['id'], $velden);
        $opdracht = Opdracht::where('gripp_id', $r['id'])->first();

        $this->groepenOpbouwen('opdracht_id', $opdracht->id, $r['projectlines'] ?? [], 'Opdracht '.$opdracht->nummer);
    }

    /**
     * Geschreven uren uit Gripp per opdracht (alleen inzien). Opdrachten waarvan nog niets is opgehaald: alle uren,
     * 25 opdrachten per vraag. Daarna alleen uren die sinds de vorige keer nieuw of gewijzigd zijn.
     * Medewerkers worden niet overgenomen; alleen datum en aantal uur.
     */
    private function uren(?CarbonInterface $vanaf): void
    {
        $opdrachten = Opdracht::whereNotNull('gripp_id')->pluck('id', 'gripp_id');

        $nieuw = Opdracht::whereNotNull('gripp_id')->whereNull('gripp_uren_op')->pluck('gripp_id');
        foreach ($nieuw->chunk(25) as $groep) {
            $ids = $groep->values()->all();
            foreach ($this->gripp->alles('hour', [$this->filter('hour.offerprojectbase', 'in', $ids)]) as $r) {
                $this->uur($r, $opdrachten);
            }
            Opdracht::whereIn('gripp_id', $ids)->update(['gripp_uren_op' => now()]);
        }

        if ($vanaf !== null) {
            foreach ($this->gewijzigdSinds('hour', $vanaf) as $r) {
                $this->uur($r, $opdrachten);
            }
        }
    }

    /** @param  Collection<int, int>  $opdrachten  gripp_id => id */
    private function uur(array $r, Collection $opdrachten): void
    {
        $opdrachtId = $opdrachten[$r['offerprojectbase']['id'] ?? 0] ?? null;
        if ($opdrachtId === null) {
            return; // uren op een offerte of op een opdracht die niet in de app staat
        }
        // Waterjet-tijd schrijft Gripp ook als uur, maar op een regel in minuten (Waterjet snijden).
        $eenheid = isset($r['offerprojectline']['id'])
            ? Offerteregel::where('gripp_id', $r['offerprojectline']['id'])->value('eenheid') : null;
        $this->bewaar(GrippUur::class, 'uren', $r['id'], [
            'opdracht_id' => $opdrachtId,
            'datum' => isset($r['date']['date']) ? substr((string) $r['date']['date'], 0, 10) : null,
            'uren' => round((float) ($r['amount'] ?? 0), 3),
            'soort' => str_starts_with(mb_strtolower((string) $eenheid), 'min') ? 'waterjet' : 'uren',
        ]);
    }

    /**
     * Archief verkoopfacturen (alle jaren, alleen inzien). Eerste keer alles, daarna alleen nieuw of gewijzigd.
     * Regels worden elke keer opnieuw opgebouwd zoals in Gripp.
     */
    private function verkoopfacturen(?CarbonInterface $vanaf): void
    {
        foreach ($this->gewijzigdSinds('invoice', $vanaf, self::OFFERTES_PER_PAGINA) as $r) {
            DB::transaction(fn () => $this->verkoopfactuur($r));
        }
    }

    private function verkoopfactuur(array $r): void
    {
        $relatie = isset($r['company']['id']) ? Relatie::where('gripp_id', $r['company']['id'])->first() : null;
        $datum = fn (?array $d) => isset($d['date']) ? substr((string) $d['date'], 0, 10) : null;
        $regels = $r['invoicelines'] ?? [];
        $projectId = collect($regels)->pluck('project.id')->filter()->first();
        $status = mb_strtolower((string) ($r['status']['searchname'] ?? $r['status']['id'] ?? ''));

        $factuur = $this->bewaar(Verkoopfactuur::class, 'verkoopfacturen', $r['id'], [
            'nummer' => (int) $r['number'],
            'datum' => $datum($r['date'] ?? null) ?? $datum($r['createdon'] ?? null),
            'vervaldatum' => $datum($r['expirydate'] ?? null),
            'relatie_id' => $relatie?->id,
            'relatie_naam' => $relatie?->naam ?? $this->tekst($r['company']['searchname'] ?? null),
            'contactpersoon_naam' => $this->zonderBedrijf($r['contact']['searchname'] ?? null),
            'onderwerp' => $this->tekst($r['subject'] ?? null),
            'klantreferentie' => $this->tekst($r['clientreference'] ?? null),
            'omschrijving' => $this->platteTekst($r['description'] ?? null),
            'status' => str_contains($status, 'concept') ? 'concept' : 'verzonden',
            'excl_cent' => $this->centen($r['totalincldiscountexclvat'] ?? 0),
            'incl_cent' => $this->centen($r['totalinclvat'] ?? $r['totalincldiscountinclvat'] ?? 0),
            'open_cent' => $this->centen($r['totalopeninclvat'] ?? 0),
            'opdracht_id' => $projectId ? Opdracht::where('gripp_id', $projectId)->value('id') : null,
            'pdf_url' => $this->tekst($r['directpdfurl'] ?? null),
        ]);

        usort($regels, fn ($a, $b) => ($a['_ordering'] ?? 0) <=> ($b['_ordering'] ?? 0));
        $factuur->regels()->delete();
        foreach (array_values($regels) as $i => $regel) {
            $groep = ($regel['rowtype']['id'] ?? 1) == 2;
            $factuur->regels()->create([
                'volgorde' => $i + 1,
                'is_groep' => $groep,
                'naam' => $groep ? $this->tekst($regel['additionalsubject'] ?? null) : $this->productUitZoeknaam($regel['product']['searchname'] ?? null)[0],
                'omschrijving' => $this->platteTekst($regel['description'] ?? null),
                'aantal' => (float) ($regel['amount'] ?? 0),
                'eenheid' => $this->tekst($regel['unit']['searchname'] ?? null),
                'prijs_cent' => $this->centen($regel['sellingprice'] ?? 0),
                'korting_procent' => (float) ($regel['discount'] ?? 0),
                'btw_procent' => isset($regel['vat']) ? (float) $this->btw($regel['vat'])->percentage : 21,
                'grootboek' => preg_match('/\((\d+)\)\s*$/', (string) ($regel['ledger']['searchname'] ?? ''), $m) ? $m[1] : null,
            ]);
        }
    }

    private function inkoopfacturen(?CarbonInterface $vanaf): void
    {
        foreach ($this->gewijzigdSinds('purchaseinvoice', $vanaf, self::OFFERTES_PER_PAGINA) as $r) {
            DB::transaction(fn () => $this->inkoopfactuur($r));
        }
    }

    /** Inkoopfactuur met regels en (de namen van) de bijlagen; de bestanden zelf haalt hmw:gripp-bijlagen op. */
    private function inkoopfactuur(array $r): void
    {
        $relatie = isset($r['company']['id']) ? Relatie::where('gripp_id', $r['company']['id'])->first() : null;
        $datum = fn (?array $d) => isset($d['date']) ? substr((string) $d['date'], 0, 10) : null;
        $regels = $r['purchaseinvoicelines'] ?? [];
        usort($regels, fn ($a, $b) => [($a['_ordering'] ?? 0), $a['id'] ?? 0] <=> [($b['_ordering'] ?? 0), $b['id'] ?? 0]);
        // Excl. btw: som van de regels (Gripp geeft bij inkoop geen betrouwbaar excl-totaal).
        $excl = array_sum(array_map(fn ($g) => (int) round(((float) ($g['amount'] ?? 0)) * $this->centen($g['sellingprice'] ?? 0)
            * (1 - ((float) ($g['discount'] ?? 0)) / 100)), $regels));

        $factuur = $this->bewaar(Inkoopfactuur::class, 'inkoopfacturen', $r['id'], [
            'nummer' => $this->tekst($r['number'] ?? null),
            'boekstuk' => $r['bookingnumber'] ?? null,
            'datum' => $datum($r['date'] ?? null) ?? $datum($r['createdon'] ?? null),
            'vervaldatum' => $datum($r['expirydate'] ?? null),
            'relatie_id' => $relatie?->id,
            'relatie_naam' => $relatie?->naam ?? $this->tekst($r['company']['searchname'] ?? null),
            'onderwerp' => $this->tekst($r['subject'] ?? null),
            'omschrijving' => $this->platteTekst($r['description'] ?? null),
            'fase' => $this->tekst($r['phase']['searchname'] ?? null),
            'excl_cent' => $excl,
            'incl_cent' => $this->centen($r['totalinclvat'] ?? 0),
            'open_cent' => $this->centen($r['totalopeninclvat'] ?? 0),
        ]);

        $opdrachten = Opdracht::whereIn('gripp_id', collect($regels)->pluck('project.id')->filter()->all())->pluck('id', 'gripp_id');
        $factuur->regels()->delete();
        foreach (array_values($regels) as $i => $regel) {
            $grootboek = (string) ($regel['ledger']['searchname'] ?? '');
            $factuur->regels()->create([
                'volgorde' => $i + 1,
                'naam' => $this->tekst($regel['additionalsubject'] ?? null),
                'omschrijving' => $this->platteTekst($regel['description'] ?? null),
                'aantal' => (float) ($regel['amount'] ?? 0),
                'prijs_cent' => $this->centen($regel['sellingprice'] ?? 0),
                'korting_procent' => (float) ($regel['discount'] ?? 0),
                'btw_procent' => preg_match('/(\d+(?:[.,]\d+)?)\s*%/', (string) ($regel['vat']['searchname'] ?? ''), $m) ? (float) str_replace(',', '.', $m[1]) : 0,
                'grootboek' => preg_match('/\((\d+)\)\s*$/', $grootboek, $m) ? $m[1] : null,
                'grootboek_naam' => $this->tekst(preg_replace('/\s*\(\d+\)\s*$/', '', $grootboek)),
                'opdracht_id' => isset($regel['project']['id']) ? ($opdrachten[$regel['project']['id']] ?? null) : null,
            ]);
        }

        // Bijlagen: nieuwe erbij; een al opgehaald bestand blijft staan.
        foreach ($r['files'] ?? [] as $bestand) {
            if (! isset($bestand['id'])) {
                continue;
            }
            $factuur->bijlagen()->firstOrCreate(['gripp_id' => (int) $bestand['id']], ['naam' => $this->tekst($bestand['searchname'] ?? null) ?? 'bijlage-'.$bestand['id']]);
        }
    }

    /**
     * Groepen en regels van een offerte of opdracht opnieuw opbouwen zoals in Gripp (cascade verwijdert de regels).
     *
     * @param  'offerte_id'|'opdracht_id'  $kolom
     */
    private function groepenOpbouwen(string $kolom, int $id, array $regels, string $naamVoorMelding): void
    {
        $groepIds = Offertegroep::where($kolom, $id)->pluck('id');
        Offerteregel::whereIn('offertegroep_id', $groepIds)->delete();
        Offertegroep::whereIn('id', $groepIds)->delete();

        usort($regels, fn ($a, $b) => ($a['_ordering'] ?? 0) <=> ($b['_ordering'] ?? 0));

        $groep = null;
        $groepVolgorde = 0;
        $regelVolgorde = 0;
        foreach ($regels as $regel) {
            $soort = mb_strtoupper((string) ($regel['rowtype']['searchname'] ?? ''));
            if (str_starts_with($soort, 'GROEP')) {
                $groep = Offertegroep::create([
                    $kolom => $id,
                    'volgorde' => ++$groepVolgorde,
                    'naam' => $naam = $this->tekst($regel['additionalsubject'] ?? null),
                    // Gripp kent geen optievinkje; een groep die met "Optie" begint is een optie.
                    'is_optie' => Offertegroep::isOptieNaam($naam),
                    'regels_tonen' => ! ($regel['hidedetails'] ?? true),
                    'omschrijving' => $this->platteTekst($regel['description'] ?? null),
                    'aantal' => $this->aantal($regel['amount'] ?? 1),
                    'gripp_id' => $regel['id'] ?? null,
                ]);
                $regelVolgorde = 0;

                continue;
            }

            // Regels vóór de eerste groep: een groep zonder naam.
            $groep ??= Offertegroep::create([$kolom => $id, 'volgorde' => ++$groepVolgorde, 'aantal' => '1']);

            [$productNaam, $productNummer] = $this->productUitZoeknaam($regel['product']['searchname'] ?? null);
            $groep->regels()->create([
                'volgorde' => ++$regelVolgorde,
                'product_id' => isset($regel['product']['id']) ? Product::where('gripp_id', $regel['product']['id'])->value('id') : null,
                'product_nummer' => $productNummer,
                'product_naam' => $productNaam,
                'omschrijving' => $this->platteTekst($regel['description'] ?? null),
                'aantal' => $this->aantal($regel['amount'] ?? 0),
                'eenheid' => isset($regel['unit']['id']) ? $this->eenheid($regel['unit'])->naam : null,
                'verkoopprijs_cent' => $this->prijsCenten($regel['sellingprice'] ?? 0, $naamVoorMelding),
                'inkoopprijs_cent' => $this->prijsCenten($regel['buyingprice'] ?? 0, $naamVoorMelding),
                'korting_procent' => number_format((float) ($regel['discount'] ?? 0), 2, '.', ''),
                'btw_procent' => isset($regel['vat']) ? $this->btw($regel['vat'])->percentage : 21,
                'gripp_id' => $regel['id'] ?? null,
            ]);
        }
    }

    private function offerteStatus(array $r): OfferteStatus
    {
        $tekst = mb_strtolower(($r['status']['searchname'] ?? '').' '.($r['acceptancestatus']['searchname'] ?? '').' '.($r['phase']['searchname'] ?? ''));

        return match (true) {
            str_contains($tekst, 'afgewezen') || str_contains($tekst, 'verloren') || str_contains($tekst, 'declined') => OfferteStatus::Afgewezen,
            str_contains($tekst, 'akkoord') || str_contains($tekst, 'geaccepteerd') || str_contains($tekst, 'gewonnen') || str_contains($tekst, 'accepted') || ! empty($r['acceptedon']) => OfferteStatus::Akkoord,
            str_contains($tekst, 'verzonden') || str_contains($tekst, 'verstuurd') => OfferteStatus::Verzonden,
            default => OfferteStatus::Concept,
        };
    }

    /** "Arbeid (20015)" → ["Arbeid", 20015]; "Groep" → ["Groep", null] */
    private function productUitZoeknaam(?string $zoeknaam): array
    {
        $zoeknaam = $this->tekst($zoeknaam);
        if ($zoeknaam !== null && preg_match('/^(.*\S)\s*\((\d+)\)$/u', $zoeknaam, $m)) {
            return [$m[1], (int) $m[2]];
        }

        return [$zoeknaam, null];
    }

    /** "Bedrijf B.V. - Jan Jansen" → "Jan Jansen" */
    private function zonderBedrijf(?string $zoeknaam): ?string
    {
        $zoeknaam = $this->tekst($zoeknaam);

        return $zoeknaam === null ? null : trim(preg_replace('/^.* - /u', '', $zoeknaam));
    }

    /** Aantal zo precies als Gripp het geeft (Gripp rekent met veel decimalen). */
    private function aantal(mixed $waarde): string
    {
        if (is_float($waarde)) {
            $waarde = json_encode($waarde); // kortste exacte weergave, geen afronding op 14 cijfers
        }
        $tekst = trim((string) $waarde);

        return is_numeric($tekst) ? (string) BigDecimal::of($tekst) : '0';
    }

    /** Prijs naar centen; meer dan 2 decimalen wordt gemeld en afgerond. */
    private function prijsCenten(mixed $waarde, string $waar): int
    {
        try {
            return $this->centen($waarde);
        } catch (\InvalidArgumentException) {
            $this->melding(str_starts_with($waar, 'Opdracht') ? 'opdrachten' : 'offertes', "{$waar}: prijs {$waarde} heeft meer dan 2 decimalen, afgerond.");

            return (int) round(((float) $waarde) * 100);
        }
    }

    // ---------------------------------------------------------------- hulpjes

    /**
     * Nieuw of bijwerken op gripp_id; telt mee in de tellers.
     *
     * @template T of Model
     *
     * @param  class-string<T>  $model
     * @return T
     */
    /**
     * Relaties en contactpersonen: vanaf eind 2026 is de app leidend (Stefan, 30-12-2026). Een nieuwe uit Gripp komt
     * er nog bij, maar een bestaande wordt niet meer overschreven: wijzigen doe je in de app.
     */
    private function bewaarNieuw(string $model, string $onderdeel, int $grippId, array $velden): Model
    {
        return $this->bewaar($model, $onderdeel, $grippId, $velden, alleenNieuw: true);
    }

    private function bewaar(string $model, string $onderdeel, int $grippId, array $velden, bool $alleenNieuw = false): Model
    {
        $record = $model::firstOrNew(['gripp_id' => $grippId]);
        $nieuw = ! $record->exists;
        if (! $nieuw && $alleenNieuw) {
            return $record;
        }
        $record->fill($velden);

        if ($nieuw || $record->isDirty()) {
            $record->save();
            $this->tellers[$onderdeel][$nieuw ? 'nieuw' : 'bijgewerkt']++;
        }

        return $record;
    }

    /** Alles, of alleen wat sinds $vanaf nieuw of gewijzigd is (twee vragen: aangemaakt en gewijzigd). */
    private function gewijzigdSinds(string $onderdeel, ?CarbonInterface $vanaf, ?int $perPagina = null): iterable
    {
        if ($vanaf === null) {
            yield from $this->gripp->alles($onderdeel, [], $perPagina);

            return;
        }

        $gezien = [];
        foreach (['createdon', 'updatedon'] as $veld) {
            foreach ($this->gripp->alles($onderdeel, [$this->filter("{$onderdeel}.{$veld}", 'greaterequals', $vanaf)], $perPagina) as $r) {
                if (! isset($gezien[$r['id']])) {
                    $gezien[$r['id']] = true;
                    yield $r;
                }
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function grippPakketten(): array
    {
        return $this->grippPakketten ??= iterator_to_array($this->gripp->alles('packet'), false);
    }

    private function filter(string $veld, string $operator, mixed $waarde): array
    {
        if ($waarde instanceof CarbonInterface) {
            $waarde = $waarde->copy()->setTimezone('Europe/Amsterdam')->format('Y-m-d H:i:s');
        }

        return ['field' => $veld, 'operator' => $operator, 'value' => $waarde];
    }

    private function vanaf(string $onderdeel): ?CarbonInterface
    {
        $vanaf = DB::table('gripp_sync_status')->where('onderdeel', $onderdeel)->value('vanaf');

        return $vanaf ? now()->parse($vanaf)->subMinutes(self::MARGE_MINUTEN) : null;
    }

    private function bewaarStatus(string $onderdeel, CarbonInterface $start): void
    {
        $t = $this->tellers[$onderdeel];
        DB::table('gripp_sync_status')->updateOrInsert(['onderdeel' => $onderdeel], [
            'vanaf' => $start,
            'gelukt_op' => now(),
            'nieuw' => $t['nieuw'],
            'bijgewerkt' => $t['bijgewerkt'],
            'overgeslagen' => $t['overgeslagen'],
            'melding' => $t['meldingen'] ? implode("\n", $t['meldingen']) : null,
            'updated_at' => now(),
        ]);
    }

    private function melding(string $onderdeel, string $tekst): void
    {
        $this->tellers[$onderdeel]['meldingen'][] = $tekst;
    }

    /**
     * Omschrijvingen uit Gripp bevatten HTML (<br>, &nbsp;, <b>). Maak er gewone tekst van,
     * met regelovergangen waar Gripp een nieuwe regel had.
     */
    private function platteTekst(mixed $waarde): ?string
    {
        $tekst = $this->tekst($waarde);
        if ($tekst === null) {
            return null;
        }

        $tekst = preg_replace('#<br\s*/?>|</p>|</div>|</li>#i', "\n", $tekst);
        $tekst = html_entity_decode(strip_tags($tekst), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $tekst = str_replace("\u{00A0}", ' ', $tekst);
        $regels = array_map(fn ($r) => trim(preg_replace('/[ \t]+/', ' ', $r)), explode("\n", $tekst));
        $tekst = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $regels)));

        return $tekst === '' ? null : $tekst;
    }

    private function tekst(mixed $waarde): ?string
    {
        if ($waarde === null || is_array($waarde)) {
            return null;
        }
        $waarde = trim((string) $waarde);

        return $waarde === '' ? null : $waarde;
    }

    private function centen(mixed $waarde): int
    {
        if (is_float($waarde)) {
            $waarde = number_format($waarde, 2, '.', '');
        }

        return Bedrag::naarCenten(is_int($waarde) ? $waarde : (string) $waarde);
    }

    private function aanhef(?array $waarde): ?Aanhef
    {
        return match ((int) ($waarde['id'] ?? 0)) {
            1 => Aanhef::Heer,
            2 => Aanhef::Mevrouw,
            3 => Aanhef::HeerMevrouw,
            default => null,
        };
    }

    private function eenheid(?array $unit): Eenheid
    {
        if (! isset($unit['id'])) {
            return Eenheid::metNaam('stuks');
        }

        return Eenheid::where('gripp_id', $unit['id'])->first()
            ?? Eenheid::create([
                'naam' => mb_strtolower($this->tekst($unit['searchname'] ?? null) ?? 'eenheid '.$unit['id']),
                'gripp_id' => $unit['id'],
            ]);
    }

    private function btw(?array $vat): BtwTarief
    {
        $tarief = isset($vat['id']) ? BtwTarief::where('gripp_id', $vat['id'])->first() : null;
        if ($tarief) {
            return $tarief;
        }

        $naam = mb_strtolower($vat['searchname'] ?? '');
        $code = match (true) {
            str_contains($naam, 'verlegd') => 'verlegd',
            str_contains($naam, '21') => 'hoog',
            str_contains($naam, '9') => 'laag',
            str_contains($naam, '0') => 'nul',
            default => throw new GrippFout('Onbekend btw-tarief in Gripp: '.json_encode($vat)),
        };

        return BtwTarief::metCode($code);
    }

    /** Land naar landcode. Onbekend: NL, en het origineel in de notitie. */
    private function land(?string $land, array &$notities, string $standaard = 'NL'): string
    {
        $schoon = mb_strtolower(trim((string) $land));
        if ($schoon === '') {
            return $standaard;
        }

        $codes = [
            'nl' => 'NL', 'nederland' => 'NL', 'netherlands' => 'NL', 'the netherlands' => 'NL', 'holland' => 'NL',
            'be' => 'BE', 'belgie' => 'BE', 'belgië' => 'BE', 'belgium' => 'BE',
            'de' => 'DE', 'duitsland' => 'DE', 'germany' => 'DE', 'deutschland' => 'DE',
            'fr' => 'FR', 'frankrijk' => 'FR', 'france' => 'FR',
            'gb' => 'GB', 'uk' => 'GB', 'engeland' => 'GB', 'verenigd koninkrijk' => 'GB', 'united kingdom' => 'GB',
            'us' => 'US', 'usa' => 'US', 'united states' => 'US', 'verenigde staten' => 'US',
            'cw' => 'CW', 'curacao' => 'CW', 'curaçao' => 'CW',
            'gr' => 'GR', 'griekenland' => 'GR', 'greece' => 'GR', 'kos' => 'GR',
        ];

        if (isset($codes[$schoon])) {
            return $codes[$schoon];
        }

        $notities[] = 'Land in Gripp: '.trim($land);

        return $standaard;
    }
}
