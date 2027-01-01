<?php

namespace App\Informer;

use App\Models\Relatie;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Praat met de Informer API. Maakt alleen relaties en conceptfacturen aan; definitief maken en versturen doet
 * Stefan in Informer (daar krijgt de factuur zijn nummer).
 */
class InformerClient
{
    public function __construct(
        private readonly string $url,
        private readonly ?string $apiKey,
        private readonly ?string $securityCode,
    ) {}

    public static function uitConfig(): self
    {
        return new self(config('informer.url'), config('informer.api_key'), config('informer.security_code'));
    }

    public function isIngesteld(): bool
    {
        return filled($this->apiKey) && filled(config('informer.btw_id')) && filled(config('informer.grootboek_id'));
    }

    /** Informer-relatie van deze relatie: eerder gekoppeld, op naam gevonden of nieuw aangemaakt. Bewaart de koppeling. */
    public function relatieVoor(Relatie $relatie): int
    {
        if ($relatie->informer_id) {
            $this->relatieBijwerken((int) $relatie->informer_id, $relatie);

            return (int) $relatie->informer_id;
        }

        $naam = mb_strtolower(trim($relatie->naam));
        $gevonden = $this->vraag('get', 'relations', ['search' => $relatie->naam, 'records' => 100, 'page' => 0])['relation'] ?? [];
        foreach ((array) $gevonden as $id => $r) {
            $hunNaam = mb_strtolower(trim((string) ($r['company_name'] ?? trim(($r['firstname'] ?? '').' '.($r['surname'] ?? '')))));
            if ($hunNaam === $naam) {
                $relatie->update(['informer_id' => (int) ($r['id'] ?? $id)]);
                $this->relatieBijwerken((int) $relatie->informer_id, $relatie);

                return (int) $relatie->informer_id;
            }
        }

        $antwoord = $this->vraag('post', 'relation', self::relatieGegevens($relatie));
        $id = (int) ($antwoord['id'] ?? 0);
        if ($id === 0) {
            throw new InformerFout('Informer gaf geen nummer terug voor de nieuwe relatie.');
        }
        $relatie->update(['informer_id' => $id]);

        return $id;
    }

    /** Zet de gegevens uit de app (adres, btw-nummer, factuur-e-mail) ook in Informer, zodat die gelijk blijven. */
    private function relatieBijwerken(int $id, Relatie $relatie): void
    {
        try {
            // Bij bijwerken weigert Informer naamvelden die niet bij het soort relatie horen ("Relation type is not set to Private(1)").
            $gegevens = self::relatieGegevens($relatie);
            $weg = $gegevens['relation_type'] === '1' ? ['company_name'] : ['firstname', 'surname_prefix', 'surname'];
            $this->vraag('put', "relation/{$id}", array_diff_key($gegevens, array_flip($weg)));
        } catch (InformerFout $e) {
            throw new InformerFout('Klantgegevens bijwerken in Informer lukte niet. '.$e->getMessage());
        }
    }

    /** @return int het interne nummer van de conceptfactuur in Informer */
    public function conceptfactuur(array $gegevens): int
    {
        $antwoord = $this->vraag('post', 'invoice/sales', $gegevens);
        $id = (int) ($antwoord['invoice_id'] ?? $antwoord['id'] ?? 0);
        if ($id === 0) {
            throw new InformerFout('Informer gaf geen nummer terug voor de conceptfactuur.');
        }

        return $id;
    }

    /** De factuur zoals Informer hem nu kent, of null als hij daar niet (meer) bestaat. */
    public function factuur(int $id): ?array
    {
        $json = $this->vraag('get', "invoice/sales/{$id}");
        $f = $json['sales'] ?? $json['invoice'] ?? $json;
        if (is_array($f) && isset($f[$id]) && is_array($f[$id])) {
            $f = $f[$id];
        } elseif (is_array($f) && count($f) === 1 && is_array(reset($f)) && ! isset($f['totals'])) {
            $f = reset($f);
        }

        return is_array($f) && $f !== [] ? $f : null;
    }

    /**
     * Inkoopfacturen uit Informer, pagina voor pagina (samenvatting per factuur, zonder regels).
     *
     * @return \Generator<int, array<string, mixed>> sleutel = Informer-id
     */
    public function inkoopfacturen(?string $gewijzigdSinds = null): \Generator
    {
        for ($pagina = 0; $pagina < 200; $pagina++) {
            $json = $this->vraag('get', 'invoices/purchase', array_filter(['page' => $pagina, 'records' => 100, 'changed_since' => $gewijzigdSinds], fn ($w) => $w !== null));
            $lijst = self::lijst($json, 'purchase');
            foreach ($lijst as $id => $f) {
                yield $id => $f;
            }
            $volgende = $json['pagination']['next'] ?? null;
            if (count($lijst) < 100 && $volgende === null) {
                break;
            }
            if (array_key_exists('pagination', $json) && $volgende === null) {
                break;
            }
        }
    }

    /** Eén inkoopfactuur met regels, of null als hij niet (meer) bestaat. */
    public function inkoopfactuur(int $id): ?array
    {
        $json = $this->vraag('get', "invoice/purchase/{$id}");
        $f = $json['purchase'] ?? $json['invoice'] ?? $json;
        if (is_array($f) && isset($f[$id]) && is_array($f[$id])) {
            $f = $f[$id];
        }

        return is_array($f) && $f !== [] ? $f : null;
    }

    /** Naam van een relatie in Informer (leverancier), of null. */
    public function relatieNaam(int $id): ?string
    {
        $json = $this->vraag('get', "relation/{$id}");
        $r = $json['relation'] ?? $json;
        if (is_array($r) && isset($r[$id]) && is_array($r[$id])) {
            $r = $r[$id];
        }
        $naam = trim((string) ($r['company_name'] ?? ''));
        if ($naam === '') {
            $naam = trim(implode(' ', array_filter([$r['firstname'] ?? null, $r['surname_prefix'] ?? null, $r['surname'] ?? null])));
        }

        return $naam !== '' ? $naam : null;
    }

    /** Grootboekrekeningen: Informer-id => [nummer, naam]. */
    public function grootboeken(): array
    {
        $uit = [];
        foreach (self::lijst($this->vraag('get', 'ledgers'), 'ledgers') as $id => $g) {
            $uit[(int) ($g['id'] ?? $g['ledger_id'] ?? $id)] = [(string) ($g['number'] ?? $g['ledger_number'] ?? $g['code'] ?? ''), (string) ($g['description'] ?? $g['name'] ?? '')];
        }

        return $uit;
    }

    /**
     * Lijst uit een Informer-antwoord: {"purchase": {"12": {...}}} of {"purchase": [{id: 12, ...}]} of los.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function lijst(array $json, string $sleutel): array
    {
        $lijst = $json[$sleutel] ?? $json['invoices'] ?? $json['data'] ?? $json['items'] ?? $json;
        $uit = [];
        foreach (is_array($lijst) ? $lijst : [] as $k => $rij) {
            if (! is_array($rij) || $k === 'pagination') {
                continue;
            }
            $id = (int) ($rij['invoice_id'] ?? $rij['id'] ?? (is_numeric($k) && ! array_is_list($lijst) ? $k : 0));
            if ($id > 0) {
                $uit[$id] = $rij;
            }
        }

        return $uit;
    }

    public static function relatieGegevens(Relatie $r): array
    {
        $particulier = $r->soort?->value === 'particulier';
        preg_match('/^(\d+)\s*(.*)$/u', trim((string) $r->huisnummer), $hn);

        // Informer wil elk veld meekrijgen, ook als het leeg is ("phone_number: not set").
        return array_map(fn ($w) => (string) ($w ?? ''), [
            'relation_type' => $particulier ? '1' : '0',
            'company_name' => $particulier ? null : $r->naam,
            'firstname' => $particulier ? ($r->voornaam ?: $r->naam) : null,
            'surname_prefix' => $particulier ? $r->tussenvoegsel : null,
            'surname' => $particulier ? ($r->achternaam ?: $r->naam) : null,
            'street' => $r->straat ?: '-',
            'house_number' => $hn[1] ?? ($r->huisnummer ?: '-'),
            'house_number_suffix' => ($hn[2] ?? '') ?: null,
            'zip' => $r->postcode ?: '-',
            'city' => $r->plaats ?: '-',
            'country' => $r->land ?: 'NL',
            'email' => $r->email,
            'email_invoice' => $r->factuur_email,
            'phone_number' => $r->telefoon ?: $r->mobiel,
            'fax_number' => null,
            'web' => $r->website,
            'coc' => preg_replace('/\D/', '', (string) $r->kvk_nummer),
            // Btw-nummer zonder spaties en punten: NL123456789B01.
            'vat' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $r->btw_nummer)),
            'iban' => $r->iban,
            'bic' => $r->bic,
        ]);
    }

    private function vraag(string $methode, string $pad, array $gegevens = []): array
    {
        if (blank($this->apiKey)) {
            throw new InformerFout('De koppeling met Informer is nog niet ingesteld (API-sleutel ontbreekt).');
        }

        try {
            $verzoek = Http::baseUrl($this->url)->acceptJson()->timeout(30)
                ->withHeaders(array_filter(['Apikey' => $this->apiKey, 'Securitycode' => $this->securityCode]));
            $antwoord = $methode === 'get' ? $verzoek->get($pad, $gegevens) : $verzoek->asJson()->{$methode}($pad, $gegevens);
        } catch (ConnectionException) {
            throw new InformerFout('Informer is niet bereikbaar. Probeer het over een paar minuten opnieuw.');
        }

        $json = $antwoord->json();
        if ($antwoord->status() === 401 || $antwoord->status() === 403) {
            throw new InformerFout('Informer weigert de API-sleutel (status '.$antwoord->status().'). Controleer de sleutel'.(blank($this->securityCode) ? '; mogelijk is ook een beveiligingscode nodig.' : ' en beveiligingscode.'));
        }
        if (is_array($json) && isset($json['error'])) {
            // Informer geeft "geen resultaten" ook als fout.
            // Informer geeft "geen resultaten" ook als fout, als tekst of als lijst: ["No relations found"].
            $tekst = implode(' ', array_map('strval', (array) $json['error']));
            if ($methode === 'get' && preg_match('/^no .* found/i', trim($tekst))) {
                return [];
            }
            throw new InformerFout('Informer meldt: '.$tekst);
        }
        if (! $antwoord->successful() || ! is_array($json)) {
            throw new InformerFout("Informer gaf een onverwacht antwoord (status {$antwoord->status()}).");
        }

        return $json;
    }
}
