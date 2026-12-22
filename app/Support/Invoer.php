<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use InvalidArgumentException;

/**
 * Getallen en bedragen zoals mensen ze typen: "2,35", "€ 1.234,56", "17", "39.5".
 */
final class Invoer
{
    /** "2,5" / "1.234,5" / "39.5" → BigDecimal; null als het geen getal is. */
    public static function getal(?string $tekst): ?BigDecimal
    {
        $tekst = str_replace([' ', "\u{00A0}", '€'], '', trim((string) $tekst));
        if ($tekst === '') {
            return null;
        }
        if (str_contains($tekst, ',')) {
            $tekst = str_replace(['.', ','], ['', '.'], $tekst);
        }

        return preg_match('/^-?\d+(\.\d+)?$/', $tekst) ? BigDecimal::of($tekst) : null;
    }

    /** "€ 2,35" → 235 centen; null als het geen bedrag is (of meer dan 2 decimalen). */
    public static function centen(?string $tekst): ?int
    {
        $getal = self::getal($tekst);
        if ($getal === null) {
            return null;
        }
        try {
            return Bedrag::naarCenten((string) $getal);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
