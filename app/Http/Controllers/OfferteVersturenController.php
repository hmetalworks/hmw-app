<?php

namespace App\Http\Controllers;

use App\Enums\OfferteStatus;
use App\Models\Instelling;
use App\Models\Offerte;
use App\Models\OfferteVerzending;
use App\Offertes\OffertePdf;
use App\Verzenden\Microsoft365;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Stap 2d: offerte per mail versturen, met de offerte-PDF en de Metaalunievoorwaarden als bijlage.
 * Eerst een scherm met de mail (aanpasbaar), dan pas versturen. De verstuurde PDF wordt bewaard.
 */
class OfferteVersturenController extends Controller
{
    public const VOORWAARDEN = [
        'nl' => 'Metaalunievoorwaarden 2025.pdf',
        'en' => 'Metaalunie conditions 2025.pdf',
    ];

    public function create(Request $request, int $nummer): View
    {
        $offerte = $this->offerte($nummer);
        $taal = $request->query('taal') === 'en' ? 'en' : 'nl';

        return view('offertes.versturen', [
            'offerte' => $offerte,
            'taal' => $taal,
            'aan' => $offerte->contactpersoon?->email ?: $offerte->relatie?->email,
            'onderwerp' => ($taal === 'en' ? 'Quotation ' : 'Offerte ').$offerte->nummer.' – '.$offerte->onderwerp,
            'tekst' => $this->standaardTekst($offerte, $taal),
            'voorwaarden' => self::VOORWAARDEN[$taal],
            'ingesteld' => Microsoft365::ingesteld(),
            'test' => Microsoft365::isTest(),
            'testAdres' => Microsoft365::testAdres(),
        ]);
    }

    public function store(Request $request, int $nummer): RedirectResponse
    {
        $offerte = $this->offerte($nummer);
        $data = $request->validate([
            'aan' => ['required', 'string', 'max:500'],
            'cc' => ['nullable', 'string', 'max:500'],
            'onderwerp' => ['required', 'string', 'max:300'],
            'tekst' => ['required', 'string', 'max:10000'],
            'taal' => ['required', 'in:nl,en'],
        ], ['aan.required' => 'Vul een e-mailadres in.', 'onderwerp.required' => 'Vul een onderwerp in.', 'tekst.required' => 'Vul een tekst in.']);
        $aan = self::adressen($data['aan'], 'aan');
        $cc = self::adressen($data['cc'] ?? '', 'cc');

        if (! Microsoft365::ingesteld()) {
            return back()->withInput()->withErrors(['versturen' => 'Versturen via Microsoft 365 is nog niet ingesteld.']);
        }

        $pdf = OffertePdf::maak($offerte);
        try {
            $verstuurd = Microsoft365::verstuur($aan, $cc, $data['onderwerp'], str_replace("\r\n", "\n", $data['tekst']), [
                OffertePdf::bestandsnaam($offerte) => $pdf,
                self::VOORWAARDEN[$data['taal']] => File::get(resource_path('pdf/voorwaarden/'.self::VOORWAARDEN[$data['taal']])),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['versturen' => 'Niet verstuurd: '.$e->getMessage()]);
        }

        // Bewaren zoals verstuurd, ook als de offerte later nog verandert.
        File::ensureDirectoryExists($offerte->pdfMap());
        $pad = $offerte->pdfMap().'/'.now()->format('Ymd-His').'.pdf';
        File::put($pad, $pdf);
        $offerte->verzendingen()->create([
            'user_id' => $request->user()->id, 'verzonden_door' => $request->user()->name,
            'aan' => implode(', ', $aan), 'cc' => $cc ? implode(', ', $cc) : null,
            'onderwerp' => $data['onderwerp'], 'tekst' => $data['tekst'], 'taal' => $data['taal'],
            'pdf_pad' => basename($pad), 'test' => Microsoft365::isTest(),
        ]);
        if ($offerte->status === OfferteStatus::Concept) {
            $offerte->update(['status' => OfferteStatus::Verzonden]);
        }

        $melding = "Offerte {$offerte->nummer} verstuurd aan ".implode(', ', $aan).'.';
        if (Microsoft365::isTest()) {
            $melding = "Testomgeving: offerte {$offerte->nummer} is naar ".implode(', ', $verstuurd['aan']).' gestuurd, niet naar de klant.';
        }

        return redirect()->route('offertes.show', $offerte->nummer)->with('melding', $melding);
    }

    /** De PDF zoals hij verstuurd is. */
    public function pdf(int $nummer, OfferteVerzending $verzending): BinaryFileResponse
    {
        $offerte = Offerte::where('nummer', $nummer)->firstOrFail();
        abort_unless($verzending->offerte_id === $offerte->id, 404);
        $pad = $offerte->pdfMap().'/'.$verzending->pdf_pad;
        abort_unless(File::exists($pad), 404);

        return response()->file($pad, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Offerte_'.$offerte->nummer.'_verstuurd_'.$verzending->created_at->format('Y-m-d').'.pdf"']);
    }

    private function offerte(int $nummer): Offerte
    {
        $offerte = Offerte::where('nummer', $nummer)->with('groepen.regels', 'relatie', 'contactpersoon')->firstOrFail();
        abort_unless($offerte->isBewerkbaar(), 403, 'Offertes uit Gripp verstuur je niet vanuit de app.');

        return $offerte;
    }

    /** "a@b.nl, c@d.nl; e@f.nl" → lijst; fout als er één niet klopt. */
    public static function adressen(string $tekst, string $veld): array
    {
        $lijst = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', $tekst))));
        foreach ($lijst as $adres) {
            if (! filter_var($adres, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages([$veld => "\"{$adres}\" is geen geldig e-mailadres."]);
            }
        }
        if (count($lijst) > 10) {
            throw ValidationException::withMessages([$veld => 'Hoogstens 10 adressen.']);
        }

        return $lijst;
    }

    /** Ondertekening onder elke mail: voornaam, bedrijf en adresblok. */
    public static function handtekening(): string
    {
        $ik = strtok(Instelling::tekst('pdf_ondertekenaar', OffertePdf::ONDERTEKENAAR), ' ');

        return "{$ik}\nH. Metal Works\nKonnetlaantje 32, 1435 HW Rijsenhout\n0297-36 57 10\ninfo@h-metalworks.nl\nwww.h-metalworks.nl";
    }

    private function standaardTekst(Offerte $offerte, string $taal): string
    {
        $c = $offerte->contactpersoon;
        $voornaam = $c?->voornaam ?: ($offerte->contactpersoon_naam ? strtok($offerte->contactpersoon_naam, ' ') : null);
        $handtekening = self::handtekening();

        if ($taal === 'en') {
            return ($voornaam ? "Dear {$voornaam}," : 'Dear Sir or Madam,')."\n\n"
                ."Please find attached our quotation {$offerte->nummer} for {$offerte->onderwerp}, together with our general terms and conditions (Metaalunie conditions).\n\n"
                ."If you have any questions, please let me know.\n\nKind regards,\n\n".$handtekening;
        }

        return ($voornaam ? "Beste {$voornaam}," : 'Geachte heer, mevrouw,')."\n\n"
            ."In de bijlage vindt u onze offerte {$offerte->nummer} voor {$offerte->onderwerp}, met onze algemene voorwaarden (Metaalunievoorwaarden).\n\n"
            ."Heeft u vragen, dan hoor ik het graag.\n\nMet vriendelijke groet,\n\n".$handtekening;
    }
}
