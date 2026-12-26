<?php

namespace App\Support;

use App\Models\Contactpersoon;
use App\Models\Relatie;
use Illuminate\Validation\ValidationException;

/** Relatie ("Naam (1000306)" of alleen de naam) en contactpersoon uit een formulier, vastgelegd zoals op het document. */
final class RelatieKeuze
{
    /** @return array{relatie_id: int, relatie_naam: string, contactpersoon_id: ?int, contactpersoon_naam: ?string} */
    public static function uit(string $invoer, ?int $contactpersoonId): array
    {
        $invoer = trim($invoer);
        $relatie = preg_match('/\((\d+)\)$/', $invoer, $m) ? Relatie::where('klantnummer', (int) $m[1])->first() : null;
        $relatie ??= Relatie::where('naam', $invoer)->first();
        if (! $relatie) {
            throw ValidationException::withMessages(['relatie' => 'Kies een relatie uit de lijst.']);
        }
        $contact = $contactpersoonId ? Contactpersoon::where('relatie_id', $relatie->id)->find($contactpersoonId) : null;

        return [
            'relatie_id' => $relatie->id,
            'relatie_naam' => $relatie->naam,
            'contactpersoon_id' => $contact?->id,
            'contactpersoon_naam' => $contact?->volledigeNaam(),
        ];
    }
}
