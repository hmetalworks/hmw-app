<?php

namespace App\Http\Controllers;

use App\Models\Opdracht;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Montage op een vaste dag (Stefan, 27-12-2026): direct opslaan vanaf de opdracht of de planning. */
class MontageController extends Controller
{
    public function update(Request $request, int $nummer): JsonResponse
    {
        $opdracht = Opdracht::where('nummer', $nummer)->firstOrFail();
        $g = $request->validate([
            'montage_datum' => ['nullable', 'date_format:Y-m-d'],
            'montage_tijd' => ['nullable', 'date_format:H:i'],
        ], ['montage_tijd.date_format' => 'Vul de tijd in als 08:00.']);
        $datum = $g['montage_datum'] ?? null;
        $opdracht->update(['montage_datum' => $datum, 'montage_tijd' => $datum ? ($g['montage_tijd'] ?? null) : null]);

        return response()->json([
            'tekst' => $opdracht->montageTekst(),
            'kort' => $opdracht->montageTekst(kort: true),
            'week' => $opdracht->montage_datum ? \App\Models\Planning::sleutel($opdracht->montage_datum) : null,
        ]);
    }
}
