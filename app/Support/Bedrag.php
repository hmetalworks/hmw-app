<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Geldbedragen in hele centen. Nooit met kommagetallen rekenen.
 */
final class Bedrag
{
    /**
     * Zet een bedrag zoals Gripp het geeft ("85.00", "1.9", "-12.5") om naar centen.
     * Rekent met de tekst, niet met een kommagetal, zodat er geen afrondingsfouten ontstaan.
     */
    public static function naarCenten(string|int $bedrag): int
    {
        if (is_int($bedrag)) {
            return $bedrag * 100;
        }

        $tekst = trim($bedrag);
        if (! preg_match('/^(-)?(\d+)(?:\.(\d{1,2}))?$/', $tekst, $m)) {
            throw new InvalidArgumentException("Geen geldig bedrag: '{$bedrag}'");
        }

        $centen = (int) $m[2] * 100 + (int) str_pad($m[3] ?? '0', 2, '0');

        return $m[1] === '-' ? -$centen : $centen;
    }

    /** 123456 → "€ 1.234,56" */
    public static function tekst(int $centen): string
    {
        $teken = $centen < 0 ? '- ' : '';
        $centen = abs($centen);

        return '€ '.$teken.number_format(intdiv($centen, 100), 0, ',', '.').','.str_pad((string) ($centen % 100), 2, '0', STR_PAD_LEFT);
    }

    /** 11711 → "€ 117" (afgerond op hele euro's) */
    public static function heleEuros(int $centen): string
    {
        $euros = intdiv(abs($centen) + 50, 100);

        return '€ '.($centen < 0 ? '- ' : '').number_format($euros, 0, ',', '.');
    }

    /** "41.5555" → "41,56"; "12.00" → "12" */
    public static function getal(string|float|int $waarde, int $decimalen = 2): string
    {
        $tekst = number_format((float) $waarde, $decimalen, ',', '.');

        return str_contains($tekst, ',') ? rtrim(rtrim($tekst, '0'), ',') : $tekst;
    }

    /** Voor een invulveld: zonder duizendtallen (anders leest "1.584" als 1,584). "1584.000" → "1584"; "0.75" → "0,75" */
    public static function invoer(string|float|int $waarde, int $decimalen = 10): string
    {
        $tekst = number_format((float) $waarde, $decimalen, ',', '');

        return str_contains($tekst, ',') ? rtrim(rtrim($tekst, '0'), ',') : $tekst;
    }
}
