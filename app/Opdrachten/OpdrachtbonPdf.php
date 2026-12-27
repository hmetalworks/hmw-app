<?php

namespace App\Opdrachten;

use App\Models\Opdracht;
use App\Offertes\Berekening;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

/**
 * Stap 3.3: opdrachtbon (A4, print) voor de werkplaats, zoals het ontwerp. Nergens prijzen.
 * QR-code: link om op deze opdracht te klokken (klokken zelf komt in stap 4).
 */
final class OpdrachtbonPdf
{
    public static function bestandsnaam(Opdracht $opdracht): string
    {
        return "Opdrachtbon_{$opdracht->nummer}.pdf";
    }

    /** Link in de QR-code: kort en vast, zodat geprinte bonnen blijven werken. */
    public static function klokLink(Opdracht $opdracht): string
    {
        return route('klokken.opdracht', $opdracht->nummer);
    }

    /** Alles wat op de bon komt (ook voor tests): geen enkel bedrag. */
    public static function gegevens(Opdracht $opdracht): array
    {
        $opdracht->loadMissing('groepen.regels', 'contactpersoon', 'relatie', 'medewerkers');
        $qr = (new Writer(new ImageRenderer(new RendererStyle(240, 1), new SvgImageBackEnd)))->writeString(self::klokLink($opdracht));

        return [
            'opdracht' => $opdracht,
            // Geplande week komt later uit de Planning (stap 6); tot dan de week van de leverdatum.
            'week' => $opdracht->leverdatum?->isoWeek(),
            'contact' => $opdracht->contactpersoon_naam,
            'telefoon' => self::telefoon($opdracht),
            'medewerkers' => $opdracht->medewerkers->pluck('name')->implode(', '),
            // Bij nacalculatie geen gecalculeerde uren op de bon (Stefan, 27-12-2026): de werkelijke uren tellen.
            'uren' => $opdracht->factureren_op === \App\Enums\FacturerenOp::Nacalculatie ? null : Berekening::uren($opdracht->telbareRegels()),
            'groepen' => $opdracht->groepen->reject->is_optie->values()->map(fn ($g, $i) => [
                'letter' => $g->letter($i),
                'naam' => $g->naam ?: 'Groep '.$g->letter($i),
                'aantal' => $g->aantal,
                'omschrijving' => $g->omschrijving,
            ])->all(),
            'qr' => 'data:image/svg+xml;base64,'.base64_encode($qr),
            'fonts' => resource_path('pdf/fonts'),
        ];
    }

    /**
     * Telefoon van de klant (Stefan, 27-12-2026): bij voorkeur een 06-nummer, anders de vaste lijn.
     * Eerst van de contactpersoon, dan van de relatie.
     */
    public static function telefoon(Opdracht $opdracht): ?string
    {
        $c = $opdracht->contactpersoon;
        $r = $opdracht->relatie;
        $nummers = array_values(array_filter(array_map(fn ($n) => trim((string) $n),
            [$c?->mobiel, $c?->telefoon, $r?->mobiel, $r?->telefoon])));
        foreach ($nummers as $nummer) {
            if (preg_match('/^(06|\+316|00316)/', preg_replace('/[\s\-().]/', '', $nummer))) {
                return $nummer;
            }
        }

        return $nummers[0] ?? null;
    }

    public static function maak(Opdracht $opdracht): string
    {
        $fontCache = storage_path('framework/cache/pdf-fonts');
        File::ensureDirectoryExists($fontCache);
        $opties = new Options;
        $opties->setChroot([resource_path('pdf')]);
        $opties->setFontDir($fontCache);
        $opties->setFontCache($fontCache);
        $opties->setIsRemoteEnabled(false);
        $opties->setDefaultFont('Roboto');
        $opties->setDpi(96);

        $dompdf = new Dompdf($opties);
        $dompdf->loadHtml(view('opdrachten.bon', self::gegevens($opdracht))->render(), 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return $dompdf->output();
    }
}
