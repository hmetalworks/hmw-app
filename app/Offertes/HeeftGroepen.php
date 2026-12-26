<?php

namespace App\Offertes;

use App\Models\Offertegroep;

/** Rekenwerk van offertes én opdrachten: groepen met regels, opties tellen niet mee. */
trait HeeftGroepen
{
    /** @return list<array> regels van de groepen die meetellen (geen opties) */
    public function telbareRegels(bool $metOpties = false): array
    {
        return $this->groepen->reject(fn (Offertegroep $g) => $g->is_optie && ! $metOpties)
            ->flatMap(fn (Offertegroep $g) => $g->regels->map->rekenwaarden())
            ->values()->all();
    }

    /**
     * Totalen zonder opties; met $metOpties alle groepen (zoals Gripp, dat geen opties kent).
     *
     * @return array{excl: int, btw: int, incl: int}
     */
    public function totalen(bool $metOpties = false): array
    {
        $regels = $this->telbareRegels($metOpties);
        $excl = Berekening::prijs($regels);
        $btw = Berekening::btw($regels);

        return ['excl' => $excl, 'btw' => $btw, 'incl' => $excl + $btw];
    }
}
