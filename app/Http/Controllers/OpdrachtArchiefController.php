<?php

namespace App\Http\Controllers;

use App\Models\Opdracht;
use Illuminate\Http\RedirectResponse;

/** Opdracht naar het archief (gefactureerd of klaar) of terug naar lopend/afgerond. Kantoor en Werkplaats. */
class OpdrachtArchiefController extends Controller
{
    public function archiveren(int $nummer): RedirectResponse
    {
        $opdracht = Opdracht::where('nummer', $nummer)->firstOrFail();
        $opdracht->update(['gearchiveerd_op' => $opdracht->gearchiveerd_op ?? now()]);

        return back()->with('melding', 'Opdracht '.$opdracht->nummer.' staat in het archief.');
    }

    public function terugzetten(int $nummer): RedirectResponse
    {
        $opdracht = Opdracht::where('nummer', $nummer)->firstOrFail();
        $opdracht->update(['gearchiveerd_op' => null]);

        return back()->with('melding', 'Opdracht '.$opdracht->nummer.' is uit het archief gehaald.');
    }
}
