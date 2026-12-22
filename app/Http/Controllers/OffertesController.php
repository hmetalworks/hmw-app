<?php

namespace App\Http\Controllers;

use App\Enums\OfferteStatus;
use App\Models\Offerte;
use App\Offertes\Berekening;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Stap 2a: offertes inzien (alle jaren, uit Gripp) – alleen Kantoor, want er staan prijzen in.
 */
class OffertesController extends Controller
{
    public function index(Request $request): View
    {
        $zoek = (string) $request->query('zoek', '');
        $status = OfferteStatus::tryFrom((string) $request->query('status', ''));

        $offertes = Offerte::query()
            ->zoek($zoek)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->with('groepen.regels')
            ->orderByDesc('nummer')
            ->paginate(50)
            ->withQueryString();

        return view('offertes.index', [
            'offertes' => $offertes,
            'zoek' => $zoek,
            'status' => $status,
            'statussen' => OfferteStatus::cases(),
        ]);
    }

    public function show(int $nummer): View
    {
        $offerte = Offerte::where('nummer', $nummer)->with('groepen.regels')->firstOrFail();

        $groepen = $offerte->groepen->values()->map(fn ($groep, $i) => [
            'groep' => $groep,
            'letter' => $groep->letter($i),
            'opbrengst' => $groep->opbrengst(),
        ]);

        return view('offertes.show', [
            'offerte' => $offerte,
            'groepen' => $groepen,
            'totaal' => Berekening::opbrengst($offerte->telbareRegels()),
            'totalen' => $offerte->totalen(),
            'gelijkAanGripp' => $offerte->gelijkAanGripp(),
        ]);
    }

    /** Kleur van het bolletje bij een bedrag per werkuur (in centen). */
    public static function kleur(?int $perUur): string
    {
        return match (true) {
            $perUur === null => 'grijs',
            $perUur >= config('hmw.per_uur_groen_vanaf') => 'groen',
            $perUur >= config('hmw.per_uur_oranje_vanaf') => 'oranje',
            default => 'rood',
        };
    }
}
