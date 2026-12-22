<?php

namespace App\Http\Controllers;

use App\Models\Instelling;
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
    public function index(): View
    {
        return view('instellingen.index', [
            'kostprijs' => Instelling::kostprijsPerUur(),
            'tarief' => Instelling::normaalTarief(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $velden = $request->validate([
            'kostprijs' => ['required', 'string', 'max:12'],
            'tarief' => ['required', 'string', 'max:12'],
        ]);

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
        if ($centen['tarief'] < $centen['kostprijs']) {
            return back()->withInput()->withErrors(['tarief' => 'Je normale tarief is lager dan je kostprijs.']);
        }

        Instelling::zet('kostprijs_per_uur_cent', $centen['kostprijs']);
        Instelling::zet('normaal_tarief_cent', $centen['tarief']);

        return redirect()->route('instellingen.index')->with('melding', 'Instellingen opgeslagen.');
    }
}
