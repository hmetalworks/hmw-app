<?php

namespace App\Gripp;

use Generator;
use Illuminate\Support\Facades\Http;

/**
 * Leest uit de Gripp API (JSON-RPC). Alleen "get": deze klasse kan niets in Gripp wijzigen.
 */
class GrippClient
{
    private int $verzoeken = 0;

    public function __construct(
        private readonly string $url,
        private readonly ?string $token,
        private readonly int $pauzeMs = 1000,
        private readonly int $perPagina = 250,
    ) {}

    public static function uitConfig(): self
    {
        return new self(
            config('gripp.url'),
            config('gripp.token'),
            (int) config('gripp.pauze_ms'),
            (int) config('gripp.per_pagina'),
        );
    }

    public function aantalVerzoeken(): int
    {
        return $this->verzoeken;
    }

    /**
     * Alle regels van een onderdeel, pagina voor pagina.
     *
     * @param  list<array{field: string, operator: string, value: mixed}>  $filters
     * @param  int|null  $perPagina  minder per keer voor grote onderdelen (offertes met regels)
     * @return Generator<int, array<string, mixed>>
     */
    public function alles(string $onderdeel, array $filters = [], ?int $perPagina = null): Generator
    {
        $start = 0;
        do {
            $resultaat = $this->pagina($onderdeel, $filters, $start, $perPagina ?? $this->perPagina);
            foreach ($resultaat['rows'] ?? [] as $rij) {
                yield $rij;
            }
            $start = $resultaat['next_start'] ?? null;
        } while (($resultaat['more_items_in_collection'] ?? false) && $start !== null);
    }

    /**
     * Inhoud van een bestand (bijlage) uit Gripp: file.getContent. Gripp geeft de inhoud als base64 (los, of in een veld),
     * of een adres waar het bestand staat.
     */
    public function bestand(int $id): string
    {
        $resultaat = $this->roep('file.getContent', [$id]);
        $inhoud = is_array($resultaat) ? ($resultaat['content'] ?? $resultaat['data'] ?? $resultaat['base64'] ?? $resultaat['file'] ?? null) : $resultaat;
        if (is_string($inhoud) && preg_match('#^https?://#', $inhoud)) {
            $antwoord = Http::withToken($this->token)->timeout(120)->get($inhoud);
            if (! $antwoord->successful()) {
                throw new GrippFout("Bestand {$id} downloaden gaf HTTP {$antwoord->status()}");
            }

            return $antwoord->body();
        }
        if (! is_string($inhoud) || $inhoud === '') {
            throw new GrippFout("Bestand {$id}: onverwacht antwoord (".(is_array($resultaat) ? 'velden: '.implode(', ', array_keys($resultaat)) : gettype($resultaat)).')');
        }
        $binair = base64_decode(preg_replace('#^data:[^,]*,#', '', $inhoud), true);

        return $binair === false ? $inhoud : $binair;
    }

    /** Eén JSON-RPC-verzoek (alleen lees-methodes), met pauze ertussen. */
    private function roep(string $methode, array $params): mixed
    {
        if (blank($this->token)) {
            throw new GrippFout('Geen Gripp-API-sleutel ingesteld (GRIPP_API_TOKEN).');
        }
        if ($this->verzoeken > 0 && $this->pauzeMs > 0) {
            usleep($this->pauzeMs * 1000);
        }
        $this->verzoeken++;

        $antwoord = Http::withToken($this->token)->acceptJson()->timeout(120)->retry(3, 5000, throw: false)
            ->post($this->url, [['method' => $methode, 'params' => $params, 'id' => $this->verzoeken]]);

        if (! $antwoord->successful()) {
            throw new GrippFout("Gripp gaf HTTP {$antwoord->status()} bij {$methode}");
        }
        $eerste = $antwoord->json('0');
        if (! is_array($eerste) || ! empty($eerste['error'])) {
            $fout = is_array($eerste) ? json_encode($eerste['error']) : 'onverwacht antwoord';
            throw new GrippFout("Gripp-fout bij {$methode}: {$fout}");
        }

        return $eerste['result'] ?? null;
    }

    /** @return array<string, mixed> */
    private function pagina(string $onderdeel, array $filters, int $start, int $perPagina): array
    {
        if (blank($this->token)) {
            throw new GrippFout('Geen Gripp-API-sleutel ingesteld (GRIPP_API_TOKEN).');
        }

        return $this->roep($onderdeel.'.get', [
            $filters,
            [
                'paging' => ['firstresult' => $start, 'maxresults' => $perPagina],
                'orderings' => [['field' => $onderdeel.'.id', 'direction' => 'asc']],
            ],
        ]) ?? [];
    }
}
