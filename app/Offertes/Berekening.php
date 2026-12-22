<?php

namespace App\Offertes;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Rekent offertes uit zoals Gripp, tot op de cent:
 * - regel = aantal × verkoopprijs × (1 − korting%), exact (niet afgerond);
 * - groepsprijs en totaal excl. btw: exacte regels optellen, pas aan het eind afronden;
 * - btw: per regel (afgerond op centen) de btw afronden en die optellen;
 * - kosten = aantal × inkoopprijs (waterjet staat al op € 1,00/min inkoop);
 * - over = prijs − kosten; per werkuur = over / uren (regels met eenheid "uur").
 *
 * Een regel is hier een array met: aantal (string), verkoopprijs_cent, inkoopprijs_cent,
 * korting_procent (string), btw_procent (int), eenheid (string|null).
 */
final class Berekening
{
    /** Exacte regelprijs in centen (niet afgerond). */
    public static function regelExact(array $regel): BigDecimal
    {
        $korting = BigDecimal::of((string) ($regel['korting_procent'] ?? '0'));

        return BigDecimal::of((string) $regel['aantal'])
            ->multipliedBy((int) $regel['verkoopprijs_cent'])
            ->multipliedBy(BigDecimal::of(100)->minus($korting))
            ->dividedBy(100, 20, RoundingMode::HalfUp);
    }

    /** Regelprijs afgerond op centen, zoals op het scherm en de PDF. */
    public static function regelTotaal(array $regel): int
    {
        return self::cent(self::regelExact($regel));
    }

    /** @param  iterable<array>  $regels */
    public static function prijs(iterable $regels): int
    {
        $som = BigDecimal::zero();
        foreach ($regels as $regel) {
            $som = $som->plus(self::regelExact($regel));
        }

        return self::cent($som);
    }

    /** @param  iterable<array>  $regels */
    public static function btw(iterable $regels): int
    {
        $btw = 0;
        foreach ($regels as $regel) {
            $btw += self::cent(BigDecimal::of(self::regelTotaal($regel))
                ->multipliedBy((int) ($regel['btw_procent'] ?? 21))
                ->dividedBy(100, 20, RoundingMode::HalfUp));
        }

        return $btw;
    }

    /** @param  iterable<array>  $regels */
    public static function kosten(iterable $regels): int
    {
        $som = BigDecimal::zero();
        foreach ($regels as $regel) {
            $som = $som->plus(BigDecimal::of((string) $regel['aantal'])->multipliedBy((int) $regel['inkoopprijs_cent']));
        }

        return self::cent($som);
    }

    /** Arbeidsuren: de regels met eenheid "uur". */
    public static function uren(iterable $regels): string
    {
        $som = BigDecimal::zero();
        foreach ($regels as $regel) {
            if (mb_strtolower((string) ($regel['eenheid'] ?? '')) === 'uur') {
                $som = $som->plus(BigDecimal::of((string) $regel['aantal']));
            }
        }

        return (string) $som->toScale(2, RoundingMode::HalfUp);
    }

    /**
     * Samenvatting voor "Wat levert het op?".
     *
     * @return array{prijs: int, kosten: int, over: int, uren: string, per_uur: ?int}
     */
    public static function opbrengst(array $regels): array
    {
        $prijs = self::prijs($regels);
        $kosten = self::kosten($regels);
        $over = $prijs - $kosten;
        $uren = self::uren($regels);

        $perUur = BigDecimal::of($uren)->isZero()
            ? null
            : self::cent(BigDecimal::of($over)->dividedBy($uren, 20, RoundingMode::HalfUp));

        return ['prijs' => $prijs, 'kosten' => $kosten, 'over' => $over, 'uren' => $uren, 'per_uur' => $perUur];
    }

    private static function cent(BigDecimal $centen): int
    {
        return $centen->toScale(0, RoundingMode::HalfUp)->toBigInteger()->toInt();
    }
}
