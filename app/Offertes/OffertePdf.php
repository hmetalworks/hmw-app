<?php

namespace App\Offertes;

use App\Models\Instelling;
use App\Models\Offerte;
use App\Models\Opdracht;
use App\Enums\FacturerenOp;
use App\Models\Offertegroep;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

/**
 * Stap 2c: PDF van een offerte, zoals het Gripp-sjabloon "Offerte kort": briefpapier, kop OFFERTE, adresblok met grijs vak,
 * per groep één regel (aantal, prijs per stuk, totaal), totalen en het slotblok met handtekening.
 * Anders dan Gripp (afgesproken met Stefan): opties staan apart en tellen niet mee in het totaal.
 * Stap 3.2: de opdrachtbevestiging gebruikt hetzelfde sjabloon (kop OPDRACHTBEVESTIGING, eigen kenmerken en slottekst).
 */
final class OffertePdf
{
    public const HANDTEKENING = 'handtekening.png'; // in storage/app/private, niet in git

    public const ONDERTEKENAAR = 'Stefan de Haan';

    public static function handtekeningPad(): string
    {
        return storage_path('app/private/'.self::HANDTEKENING);
    }

    public static function bestandsnaam(Offerte|Opdracht $offerte): string
    {
        return ($offerte instanceof Opdracht ? 'Opdrachtbevestiging_' : 'Offerte_')."{$offerte->nummer}.pdf";
    }

    /** Alles wat op de PDF komt, los van de opmaak (ook handig voor tests). */
    public static function gegevens(Offerte|Opdracht $offerte): array
    {
        $offerte->loadMissing('groepen.regels', 'relatie');
        $regel = function (Offertegroep $groep, int $i) {
            $regels = $groep->regels->map->rekenwaarden()->all();
            $prijs = Berekening::prijs($regels);
            $aantal = (float) $groep->aantal > 0 ? \Brick\Math\BigDecimal::of((string) $groep->aantal) : \Brick\Math\BigDecimal::one();

            return [
                'naam' => $groep->naam ?: 'Groep '.$groep->letter($i),
                'omschrijving' => $groep->omschrijving,
                'aantal' => $aantal,
                'prijs_per_stuk' => $aantal->toScale(10)->isEqualTo(0) ? $prijs
                    : \Brick\Math\BigDecimal::of($prijs)->dividedBy($aantal, 0, \Brick\Math\RoundingMode::HalfUp)->toInt(),
                'totaal' => $prijs,
                'incl' => $prijs + Berekening::btw($regels),
                // "Regels tonen aan klant": de losse regels (zonder lege) onder de groep.
                'regels' => ! $groep->regels_tonen ? [] : $groep->regels->filter(fn ($r) => $r->totaalCent() !== 0)->map(fn ($r) => [
                    'naam' => $r->product_naam, 'omschrijving' => $r->omschrijving, 'aantal' => (string) $r->aantal, 'eenheid' => $r->eenheid,
                    'prijs' => (int) $r->verkoopprijs_cent, 'korting' => (float) $r->korting_procent, 'totaal' => $r->totaalCent(),
                ])->values()->all(),
            ];
        };
        $groepen = $offerte->groepen->values()->map(fn ($g, $i) => ['optie' => (bool) $g->is_optie] + $regel($g, $i));

        $btwSoorten = $offerte->groepen->reject->is_optie->flatMap->regels
            ->filter(fn ($r) => $r->totaalCent() !== 0)->pluck('btw_procent')->unique()->values();

        $relatie = $offerte->relatie;
        $adres = $relatie ? [
            trim($relatie->straat.' '.$relatie->huisnummer),
            trim($relatie->postcode.'  '.$relatie->plaats),
            $relatie->land && strtoupper($relatie->land) !== 'NL' ? $relatie->land : null,
        ] : [];

        return [
            'offerte' => $offerte,
            ...($offerte instanceof Opdracht ? self::bevestiging($offerte) : self::offerteTeksten($offerte)),
            'aan' => array_values(array_filter([$offerte->relatie_naam,
                $offerte->contactpersoon_naam ? 'T.a.v. '.$offerte->contactpersoon_naam : null, ...$adres])),
            'vast' => $groepen->reject(fn ($g) => $g['optie'])->values()->all(),
            'opties' => $groepen->filter(fn ($g) => $g['optie'])->values()->all(),
            'totalen' => $offerte->totalen(),
            'btwLabel' => $btwSoorten->count() === 1 ? 'BTW '.$btwSoorten->first().'%' : 'BTW',
            'ondertekenaar' => Instelling::tekst('pdf_ondertekenaar', self::ONDERTEKENAAR),
            'handtekening' => File::exists(self::handtekeningPad()) ? self::handtekeningPad() : null,
            'achtergrond' => resource_path('pdf/briefpapier.png'),
            'fonts' => resource_path('pdf/fonts'),
        ];
    }

    private static function offerteTeksten(Offerte $offerte): array
    {
        return [
            'titel' => 'OFFERTE',
            'kenmerken' => array_filter([
                'Offertenummer' => $offerte->nummer,
                'Datum' => $offerte->datum->format('d-m-Y'),
                'Uw referentie' => $offerte->klantreferentie,
                'Geldig tot' => $offerte->geldig_dagen.' dagen na datum',
            ]),
            'slot' => [
                "Deze offerte is {$offerte->geldig_dagen} dagen geldig. Alle genoemde prijzen zijn in euro’s exclusief btw, tenzij anders vermeld, en omvatten "
                .'alleen de werkzaamheden genoemd in deze offerte en de bijbehorende specificatie. Ondergetekende heeft de algemene '
                .'voorwaarden gelezen en begrepen, en gaat akkoord met deze voorwaarden.',
                'Wij vertrouwen erop u hiermee een passende offerte te hebben gedaan en zien uw reactie graag tegemoet.',
            ],
            'voorAkkoord' => true,
        ];
    }

    /** Opdrachtbevestiging: datum = vandaag (de dag van bevestigen). */
    private static function bevestiging(Opdracht $opdracht): array
    {
        $opdracht->loadMissing('offerte');
        $prijzen = match ($opdracht->factureren_op) {
            FacturerenOp::Nacalculatie => 'Wij factureren op basis van nacalculatie: de werkelijk bestede uren en het gebruikte materiaal. '
                .'De bedragen hierboven zijn een indicatie.',
            FacturerenOp::Delen => 'Wij factureren deze opdracht in delen, in overleg.',
            default => 'Alle genoemde prijzen zijn in euro’s exclusief btw, tenzij anders vermeld.',
        };

        return [
            'titel' => 'OPDRACHTBEVESTIGING',
            'kenmerken' => array_filter([
                'Opdrachtnummer' => $opdracht->nummer,
                'Datum' => now()->format('d-m-Y'),
                'Uw referentie' => $opdracht->klantreferentie,
                'Onze offerte' => $opdracht->offerte?->nummer,
                'Leverdatum' => $opdracht->leverdatum?->format('d-m-Y'),
            ]),
            'slot' => [
                'Hartelijk dank voor uw opdracht. Hierbij bevestigen wij deze opdracht zoals hierboven omschreven.',
                $prijzen.' De opdracht omvat alleen de werkzaamheden die hierboven genoemd zijn; meer- of minderwerk stemmen wij met u af.',
                'Op deze opdracht zijn de Metaalunievoorwaarden van toepassing. Klopt er iets niet, laat het ons dan zo snel mogelijk weten.',
            ],
            'voorAkkoord' => false,
        ];
    }

    public static function maak(Offerte|Opdracht $offerte): string
    {
        $fontCache = storage_path('framework/cache/pdf-fonts');
        File::ensureDirectoryExists($fontCache);

        $opties = new Options;
        $opties->setChroot([resource_path('pdf'), storage_path('app/private')]);
        $opties->setFontDir($fontCache);
        $opties->setFontCache($fontCache);
        $opties->setIsRemoteEnabled(false);
        $opties->setDefaultFont('Roboto');
        $opties->setDpi(96);

        $dompdf = new Dompdf($opties);
        $dompdf->loadHtml(view('offertes.pdf', self::gegevens($offerte))->render(), 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        // "Pagina 1 van 2" rechtsonder, zoals Gripp.
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('Roboto', 'normal');
        $canvas->page_text(484, 778, 'Pagina {PAGE_NUM} van {PAGE_COUNT}', $font, 6.5, [0.6, 0.6, 0.6]);

        return $dompdf->output();
    }
}
