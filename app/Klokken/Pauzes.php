<?php

namespace App\Klokken;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Vaste pauzes (config/klokken.php) die van geklokte tijd afgaan. */
class Pauzes
{
    /** Minuten pauze tussen $van en $tot (over meerdere dagen als de klok is blijven lopen). */
    public static function minuten(CarbonInterface $van, CarbonInterface $tot): int
    {
        $van = CarbonImmutable::instance($van);
        $tot = CarbonImmutable::instance($tot);
        $totaal = 0;
        for ($dag = $van->startOfDay(); $dag <= $tot; $dag = $dag->addDay()) {
            foreach (self::opDag($dag) as [$begin, $eind]) {
                $b = max($van, $dag->setTimeFromTimeString($begin));
                $e = min($tot, $dag->setTimeFromTimeString($eind));
                if ($e > $b) {
                    $totaal += (int) $b->diffInMinutes($e);
                }
            }
        }

        return $totaal;
    }

    /** Pauzes die op deze dag gelden, als [begin, eind] (vrijdag alleen koffie). */
    public static function opDag(CarbonInterface $dag): array
    {
        return array_values(array_map(fn ($p) => [$p[0], $p[1]],
            array_filter(config('klokken.pauzes'), fn ($p) => in_array($dag->isoWeekday(), $p[2] ?? [1, 2, 3, 4, 5, 6, 7], true))));
    }

    /** Netto gewerkte minuten: van start tot stop, pauzes eraf. */
    public static function gewerkt(CarbonInterface $van, CarbonInterface $tot): int
    {
        return max(0, (int) floor($van->diffInMinutes($tot)) - self::minuten($van, $tot));
    }
}
