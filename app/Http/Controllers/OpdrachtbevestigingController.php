<?php

namespace App\Http\Controllers;

use App\Models\Opdracht;
use App\Models\OfferteVerzending;
use App\Offertes\OffertePdf;
use App\Verzenden\Microsoft365;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Stap 3.2: opdrachtbevestiging als PDF (zelfde sjabloon als de offerte) en per mail naar de klant,
 * met de Metaalunievoorwaarden als bijlage. Werkt zoals offerte versturen: eerst het scherm, dan pas versturen.
 */
class OpdrachtbevestigingController extends Controller
{
    public function pdf(int $nummer): Response
    {
        $opdracht = $this->opdracht($nummer);

        return response(OffertePdf::maak($opdracht), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.OffertePdf::bestandsnaam($opdracht).'"',
        ]);
    }

    public function create(Request $request, int $nummer): View
    {
        $opdracht = $this->opdracht($nummer);
        $taal = $request->query('taal') === 'en' ? 'en' : 'nl';

        return view('opdrachten.versturen', [
            'opdracht' => $opdracht,
            'taal' => $taal,
            'aan' => $opdracht->contactpersoon?->email ?: $opdracht->relatie?->email,
            'onderwerp' => ($taal === 'en' ? 'Order confirmation ' : 'Opdrachtbevestiging ').$opdracht->nummer.' – '.$opdracht->onderwerp,
            'tekst' => $this->standaardTekst($opdracht, $taal),
            'voorwaarden' => OfferteVersturenController::VOORWAARDEN[$taal],
            'ingesteld' => Microsoft365::ingesteld(),
            'test' => Microsoft365::isTest(),
            'testAdres' => Microsoft365::testAdres(),
        ]);
    }

    public function store(Request $request, int $nummer): RedirectResponse
    {
        $opdracht = $this->opdracht($nummer);
        $data = $request->validate([
            'aan' => ['required', 'string', 'max:500'],
            'cc' => ['nullable', 'string', 'max:500'],
            'onderwerp' => ['required', 'string', 'max:300'],
            'tekst' => ['required', 'string', 'max:10000'],
            'taal' => ['required', 'in:nl,en'],
        ], ['aan.required' => 'Vul een e-mailadres in.', 'onderwerp.required' => 'Vul een onderwerp in.', 'tekst.required' => 'Vul een tekst in.']);
        $aan = OfferteVersturenController::adressen($data['aan'], 'aan');
        $cc = OfferteVersturenController::adressen($data['cc'] ?? '', 'cc');

        if (! Microsoft365::ingesteld()) {
            return back()->withInput()->withErrors(['versturen' => 'Versturen via Microsoft 365 is nog niet ingesteld.']);
        }

        $pdf = OffertePdf::maak($opdracht);
        $voorwaarden = OfferteVersturenController::VOORWAARDEN[$data['taal']];
        try {
            $verstuurd = Microsoft365::verstuur($aan, $cc, $data['onderwerp'], str_replace("\r\n", "\n", $data['tekst']), [
                OffertePdf::bestandsnaam($opdracht) => $pdf,
                $voorwaarden => File::get(resource_path('pdf/voorwaarden/'.$voorwaarden)),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['versturen' => 'Niet verstuurd: '.$e->getMessage()]);
        }

        File::ensureDirectoryExists($opdracht->pdfMap());
        $pad = $opdracht->pdfMap().'/'.now()->format('Ymd-His').'.pdf';
        File::put($pad, $pdf);
        $opdracht->verzendingen()->create([
            'user_id' => $request->user()->id, 'verzonden_door' => $request->user()->name,
            'aan' => implode(', ', $aan), 'cc' => $cc ? implode(', ', $cc) : null,
            'onderwerp' => $data['onderwerp'], 'tekst' => $data['tekst'], 'taal' => $data['taal'],
            'pdf_pad' => basename($pad), 'test' => Microsoft365::isTest(),
        ]);

        $melding = Microsoft365::isTest()
            ? "Testomgeving: opdrachtbevestiging {$opdracht->nummer} is naar ".implode(', ', $verstuurd['aan']).' gestuurd, niet naar de klant.'
            : "Opdrachtbevestiging {$opdracht->nummer} verstuurd aan ".implode(', ', $aan).'.';

        return redirect()->route('opdrachten.show', $opdracht->nummer)->with('melding', $melding);
    }

    /** De bevestiging zoals hij verstuurd is. */
    public function verstuurd(int $nummer, OfferteVerzending $verzending): BinaryFileResponse
    {
        $opdracht = Opdracht::where('nummer', $nummer)->firstOrFail();
        abort_unless($verzending->opdracht_id === $opdracht->id, 404);
        $pad = $opdracht->pdfMap().'/'.$verzending->pdf_pad;
        abort_unless(File::exists($pad), 404);

        return response()->file($pad, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Opdrachtbevestiging_'.$opdracht->nummer.'_verstuurd_'.$verzending->created_at->format('Y-m-d').'.pdf"']);
    }

    private function opdracht(int $nummer): Opdracht
    {
        $opdracht = Opdracht::where('nummer', $nummer)->with('groepen.regels', 'relatie', 'contactpersoon', 'offerte')->firstOrFail();
        abort_unless($opdracht->isBewerkbaar(), 403, 'Opdrachten uit Gripp bevestig je niet vanuit de app.');

        return $opdracht;
    }

    private function standaardTekst(Opdracht $opdracht, string $taal): string
    {
        $voornaam = $opdracht->contactpersoon?->voornaam ?: ($opdracht->contactpersoon_naam ? strtok($opdracht->contactpersoon_naam, ' ') : null);
        $handtekening = OfferteVersturenController::handtekening();

        if ($taal === 'en') {
            $lever = $opdracht->leverdatum ? ', with delivery date '.$opdracht->leverdatum->format('d-m-Y') : '';

            return ($voornaam ? "Dear {$voornaam}," : 'Dear Sir or Madam,')."\n\n"
                ."Thank you for your order. Please find attached our order confirmation {$opdracht->nummer} for {$opdracht->onderwerp}{$lever}, "
                ."together with our general terms and conditions (Metaalunie conditions).\n\n"
                ."If anything is not correct, please let me know.\n\nKind regards,\n\n".$handtekening;
        }
        $lever = $opdracht->leverdatum ? ', met leverdatum '.$opdracht->leverdatum->format('d-m-Y') : '';

        return ($voornaam ? "Beste {$voornaam}," : 'Geachte heer, mevrouw,')."\n\n"
            ."Hartelijk dank voor uw opdracht. In de bijlage vindt u onze opdrachtbevestiging {$opdracht->nummer} voor {$opdracht->onderwerp}{$lever}, "
            ."met onze algemene voorwaarden (Metaalunievoorwaarden).\n\n"
            ."Klopt er iets niet, laat het mij dan weten.\n\nMet vriendelijke groet,\n\n".$handtekening;
    }
}
