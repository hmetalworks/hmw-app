<?php

namespace App\Offertes;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Rekent offertes uit zoals Gripp, tot op de cent (nagerekend op alle offertes uit Gripp):
 * - per regel: bruto = aantal × verkoopprijs, afgerond op centen;
 *   korting = bruto × korting%, afgerond op centen; regel = bruto − korting;
 * - groepsprijs en totaal excl. btw: de afgeronde regels optellen;
 * - btw: per regel de btw afronden en die optellen;
 * - kosten = aantal × inkoopprijs per regel, afgerond: materiaal, inkoop/uitbesteed werk en waterjet (€ 1,00/min);
 *   arbeidsregels tellen niet als kosten (ook zzp-uren zijn arbeidsuren);
 * - over = prijs − kosten; score per werkuur = over / arbeidsuren;
 * - winst = over − uren × kostprijs per werkuur (instelling).
 *
 * Een regel is hier een array met: aantal (string), verkoopprijs_cent, inkoopprijs_cent,
 * korting_procent (string), btw_procent (int), eenheid (string|null),
 * arbeid (bool, optioneel; zonder: eenheid "uur" telt als arbeid).
 */
final class Berekening
{
    /** Regelprijs in centen, zoals op het scherm en de PDF. */
    public static function regelTotaal(array $regel): int
    {
        $bruto = self::cent(BigDecimal::of((string) $regel['aantal'])->multipliedBy((int) $regel['verkoopprijs_cent']));
        $korting = self::cent(BigDecimal::of($bruto)
            ->multipliedBy(BigDecimal::of((string) ($regel['korting_procent'] ?? '0')))
            ->dividedBy(100, 20, RoundingMode::HalfUp));

        return $bruto - $korting;
    }

    /** @param  iterable<array>  $regels */
    public static function prijs(iterable $regels): int
    {
        $som = 0;
        foreach ($regels as $regel) {
            $som += self::regelTotaal($regel);
        }

        return $som;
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
        $som = 0;
        foreach ($regels as $regel) {
            if (! self::isArbeid($regel)) {
                $som += self::cent(BigDecimal::of((string) $regel['aantal'])->multipliedBy((int) $regel['inkoopprijs_cent']));
            }
        }

        return $som;
    }

    public static function isArbeid(array $regel): bool
    {
        return (bool) ($regel['arbeid'] ?? mb_strtolower((string) ($regel['eenheid'] ?? '')) === 'uur');
    }

    /** Arbeidsuren (2 decimalen, voor op het scherm). */
    public static function uren(iterable $regels): string
    {
        return (string) self::urenExact($regels)->toScale(2, RoundingMode::HalfUp);
    }

    private static function urenExact(iterable $regels): BigDecimal
    {
        $som = BigDecimal::zero();
        foreach ($regels as $regel) {
            if (self::isArbeid($regel)) {
                $som = $som->plus(BigDecimal::of((string) $regel['aantal']));
            }
        }

        return $som;
    }

    /**
     * Samenvatting voor "Wat levert het op?".
     * loonkosten = uren × kostprijs per werkuur; winst = over − loonkosten;
     * t.o.v. doel = over − uren × doel per uur (positief = erboven).
     * Onder het minimum aantal arbeidsuren geen score per werkuur (per_uur = null).
     *
     * @return array{prijs: int, kosten: int, over: int, uren: string, per_uur: ?int, loonkosten: int, winst: int, tov_doel: ?int, tov_doel_per_uur: ?int}
     */
    public static function opbrengst(array $regels, int $kostprijsPerUur = 0, int $doelPerUur = 0, int $minimumUren = 0): array
    {
        $prijs = self::prijs($regels);
        $kosten = self::kosten($regels);
        $over = $prijs - $kosten;
        $uren = self::urenExact($regels);

        $zonderScore = $uren->isZero() || $uren->compareTo($minimumUren) < 0;
        $perUur = $zonderScore
            ? null
            : self::cent(BigDecimal::of($over)->dividedBy($uren, 20, RoundingMode::HalfUp));
        $loonkosten = self::cent($uren->multipliedBy($kostprijsPerUur));

        return [
            'prijs' => $prijs, 'kosten' => $kosten, 'over' => $over,
            'uren' => (string) $uren->toScale(2, RoundingMode::HalfUp), 'per_uur' => $perUur,
            'loonkosten' => $loonkosten, 'winst' => $over - $loonkosten,
            'tov_doel' => $zonderScore ? null : $over - self::cent($uren->multipliedBy($doelPerUur)),
            'tov_doel_per_uur' => $zonderScore ? null : $perUur - $doelPerUur,
        ];
    }

    private static function cent(BigDecimal $centen): int
    {
        return $centen->toScale(0, RoundingMode::HalfUp)->toBigInteger()->toInt();
    }
}
