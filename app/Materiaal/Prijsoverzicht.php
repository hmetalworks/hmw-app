<?php

namespace App\Materiaal;

use Carbon\CarbonImmutable;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Stap 2e: leest Prijsoverzicht.xlsx (gemaakt door het script in "Fisher en MCB extract"): tabblad Platen (€/kg)
 * en Profielen (€/m). Kopregels in de Excel ("  RVS 304", "    Kokers") worden de groep van de rijen eronder.
 */
final class Prijsoverzicht
{
    public const TABBLADEN = ['Platen' => 'plaat', 'Profielen' => 'profiel'];

    private const KOPPEN = ['materiaal' => 'Materiaal', 'omschrijving' => 'Omschrijving', 'dimensies' => 'Dimensies',
        'dikte' => 'Dikte (mm)', 'prijs' => '/', 'datum' => 'Datum', 'leverancier' => 'Leverancier', 'ordernummer' => 'Ordernr'];

    /**
     * @return array{bijgewerkt: ?string, rijen: list<array<string, mixed>>}
     */
    public static function lees(string $pad): array
    {
        $zip = new ZipArchive;
        if ($zip->open($pad) !== true) {
            throw new RuntimeException('Dit is geen Excel-bestand (.xlsx).');
        }
        try {
            $bladen = self::bladen($zip);
            $gedeeld = self::gedeeldeTeksten($zip);
            $rijen = [];
            $bijgewerkt = null;
            foreach (self::TABBLADEN as $naam => $soort) {
                if (! isset($bladen[$naam])) {
                    throw new RuntimeException("Tabblad \"{$naam}\" niet gevonden in de Excel.");
                }
                $xml = $zip->getFromName($bladen[$naam]);
                if ($xml === false) {
                    throw new RuntimeException("Tabblad \"{$naam}\" is niet te lezen.");
                }
                [$blad, $tekst] = self::leesBlad($xml, $gedeeld, $soort, $naam);
                $rijen = array_merge($rijen, $blad);
                $bijgewerkt ??= $tekst;
            }
        } finally {
            $zip->close();
        }

        return ['bijgewerkt' => $bijgewerkt, 'rijen' => $rijen];
    }

    /** @return array<string, string> tabbladnaam => pad in de zip */
    private static function bladen(ZipArchive $zip): array
    {
        $werkboek = simplexml_load_string((string) $zip->getFromName('xl/workbook.xml'));
        $rels = simplexml_load_string((string) $zip->getFromName('xl/_rels/workbook.xml.rels'));
        if (! $werkboek || ! $rels) {
            throw new RuntimeException('Dit is geen Excel-bestand (.xlsx).');
        }
        $doelen = [];
        foreach ($rels->Relationship as $r) {
            $doel = (string) $r['Target'];
            $doelen[(string) $r['Id']] = str_starts_with($doel, '/') ? ltrim($doel, '/') : 'xl/'.$doel;
        }
        $bladen = [];
        foreach ($werkboek->sheets->sheet as $blad) {
            $id = (string) $blad->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $bladen[(string) $blad['name']] = $doelen[$id] ?? '';
        }

        return $bladen;
    }

    /** @return list<string> */
    private static function gedeeldeTeksten(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }
        $lijst = [];
        foreach (simplexml_load_string($xml)->si as $si) {
            $lijst[] = self::tekstVan($si);
        }

        return $lijst;
    }

    private static function tekstVan(SimpleXMLElement $el): string
    {
        if (isset($el->t)) {
            return (string) $el->t;
        }
        $tekst = '';
        foreach ($el->r as $r) {
            $tekst .= (string) $r->t;
        }

        return $tekst;
    }

    /** @return array{0: list<array<string, mixed>>, 1: ?string} */
    private static function leesBlad(string $xml, array $gedeeld, string $soort, string $naam): array
    {
        $blad = simplexml_load_string($xml);
        $kolommen = null;
        $materiaalKop = null;
        $groep = null;
        $bijgewerkt = null;
        $rijen = [];
        foreach ($blad->sheetData->row as $rij) {
            $cellen = [];
            foreach ($rij->c as $c) {
                $kolom = preg_replace('/\d+/', '', (string) $c['r']);
                $cellen[$kolom] = match ((string) $c['t']) {
                    's' => $gedeeld[(int) $c->v] ?? '',
                    'inlineStr' => self::tekstVan($c->is),
                    'str', 'e' => (string) $c->v,
                    default => isset($c->v) ? (string) $c->v : null,
                };
            }
            $cellen = array_filter($cellen, fn ($w) => $w !== null && $w !== '');
            if (! $cellen) {
                continue;
            }
            $eerste = (string) ($cellen['A'] ?? '');

            if ($kolommen === null) {
                if (str_contains($eerste, 'Bijgewerkt op')) {
                    $bijgewerkt = trim(preg_replace('/\s+/', ' ', explode('|', $eerste)[0]));
                }
                if (trim($eerste) === 'Materiaal') {
                    $kolommen = [];
                    foreach (self::KOPPEN as $sleutel => $kop) {
                        foreach ($cellen as $k => $w) {
                            if ($sleutel === 'prijs' ? str_contains((string) $w, '/') : trim((string) $w) === $kop) {
                                $kolommen[$sleutel] = $k;
                            }
                        }
                        if (! isset($kolommen[$sleutel])) {
                            throw new RuntimeException("Kolom \"{$kop}\" niet gevonden op tabblad \"{$naam}\".");
                        }
                    }
                }

                continue;
            }

            $omschrijving = trim((string) ($cellen[$kolommen['omschrijving']] ?? ''));
            if ($omschrijving === '') {
                // Kopregel: "  RVS 304" (materiaal) of "    Kokers" (soort profiel).
                if (preg_match('/^( *)(\S.*)$/', $eerste, $m)) {
                    if (strlen($m[1]) >= 4) {
                        $groep = trim($m[2]);
                    } else {
                        $materiaalKop = trim($m[2]);
                        $groep = null;
                    }
                }

                continue;
            }

            $prijs = $cellen[$kolommen['prijs']] ?? null;
            if (! is_numeric($prijs)) {
                continue; // geen prijs: niet meenemen
            }
            $dikte = $cellen[$kolommen['dikte']] ?? null;
            $datum = $cellen[$kolommen['datum']] ?? null;
            $rijen[] = [
                'soort' => $soort,
                'materiaal' => trim((string) ($cellen[$kolommen['materiaal']] ?? $materiaalKop ?? 'Overig')),
                'groep' => $soort === 'profiel' ? $groep : null,
                'omschrijving' => $omschrijving,
                'dimensies' => rtrim(trim((string) ($cellen[$kolommen['dimensies']] ?? '')), ','),
                'dikte_mm' => is_numeric($dikte) ? round((float) $dikte, 2) : null,
                'prijs' => round((float) $prijs, 4),
                'datum' => is_numeric($datum) ? CarbonImmutable::create(1899, 12, 30)->addDays((int) $datum)->toDateString() : null,
                'leverancier' => trim((string) ($cellen[$kolommen['leverancier']] ?? '')),
                'ordernummer' => trim((string) ($cellen[$kolommen['ordernummer']] ?? '')),
            ];
        }
        if ($kolommen === null) {
            throw new RuntimeException("Geen kopregel (Materiaal, Omschrijving, …) gevonden op tabblad \"{$naam}\".");
        }

        return [$rijen, $bijgewerkt];
    }
}
