<?php

namespace App\Http\Controllers;

use App\Models\Instelling;
use App\Offertes\OffertePdf;
use Illuminate\Support\Facades\File;
use App\Support\Bedrag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Instellingen die Kantoor zelf aanpast (alleen Kantoor: het gaat over geld).
 */
class InstellingenController extends Controller
{
    /** Veld op het formulier => sleutel in de tabel instellingen. */
    private const VELDEN = [
        'kostprijs' => 'kostprijs_per_uur_cent',
        'oranje' => 'meter_oranje_vanaf_cent',
        'groen' => 'meter_groen_vanaf_cent',
        'donkergroen' => 'meter_donkergroen_vanaf_cent',
        'max' => 'meter_max_cent',
    ];

    public function index(): View
    {
        return view('instellingen.index', [
            'waarden' => collect(self::VELDEN)->map(fn ($sleutel) => Instelling::geheelGetal($sleutel))->all(),
            'ondertekenaar' => Instelling::tekst('pdf_ondertekenaar', OffertePdf::ONDERTEKENAAR),
            'heeftHandtekening' => File::exists(OffertePdf::handtekeningPad()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $velden = $request->validate(collect(self::VELDEN)->map(fn () => ['required', 'string', 'max:12'])->all());

        $centen = [];
        foreach ($velden as $veld => $tekst) {
            try {
                $centen[$veld] = Bedrag::naarCenten(str_replace(',', '.', trim(str_replace(['€', ' '], '', $tekst))));
            } catch (InvalidArgumentException) {
                return back()->withInput()->withErrors([$veld => 'Vul een bedrag in, bijvoorbeeld 53 of 53,50.']);
            }
            if ($centen[$veld] <= 0) {
                return back()->withInput()->withErrors([$veld => 'Het bedrag moet groter zijn dan 0.']);
            }
        }

        foreach ([['oranje', 'groen'], ['groen', 'donkergroen'], ['donkergroen', 'max']] as [$laag, $hoog]) {
            if ($centen[$hoog] <= $centen[$laag]) {
                return back()->withInput()->withErrors([$hoog => 'Moet hoger zijn dan de grens ervoor.']);
            }
        }

        foreach (self::VELDEN as $veld => $sleutel) {
            Instelling::zet($sleutel, $centen[$veld]);
        }

        return redirect()->route('instellingen.index')->with('melding', 'Instellingen opgeslagen.');
    }

    /** Stap 2c: naam en handtekening onder de offerte-PDF. De handtekening staat alleen op de server, niet in git. */
    public function handtekening(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ondertekenaar' => ['required', 'string', 'max:100'],
            'handtekening' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
            'handtekening_weg' => ['boolean'],
        ], [
            'ondertekenaar.required' => 'Vul de naam in die onder de offerte staat.',
            'handtekening.image' => 'Kies een afbeelding (PNG of JPG).',
            'handtekening.mimes' => 'Kies een afbeelding (PNG of JPG).',
            'handtekening.max' => 'De afbeelding mag hoogstens 1 MB zijn.',
        ]);
        Instelling::zet('pdf_ondertekenaar', trim($data['ondertekenaar']));

        if ($request->boolean('handtekening_weg')) {
            File::delete(OffertePdf::handtekeningPad());
        } elseif ($request->hasFile('handtekening')) {
            File::ensureDirectoryExists(dirname(OffertePdf::handtekeningPad()));
            File::copy($request->file('handtekening')->getRealPath(), OffertePdf::handtekeningPad()); // PNG of JPG; de PDF herkent het zelf
        }

        return redirect()->route('instellingen.index')->with('melding', 'Offerte-PDF bijgewerkt.');
    }

    public function toonHandtekening(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless(File::exists(OffertePdf::handtekeningPad()), 404);

        return response()->file(OffertePdf::handtekeningPad(), ['Cache-Control' => 'no-store']);
    }
}
