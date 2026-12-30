<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['verkoopfactuur_id', 'volgorde', 'is_groep', 'naam', 'omschrijving', 'aantal', 'eenheid', 'prijs_cent', 'korting_procent', 'btw_procent', 'grootboek'])]
class Verkoopfactuurregel extends Model
{
    protected $table = 'verkoopfactuurregels';

    protected function casts(): array
    {
        return ['is_groep' => 'boolean', 'aantal' => 'float', 'prijs_cent' => 'integer', 'korting_procent' => 'float', 'btw_procent' => 'float'];
    }

    /** Regeltotaal excl. btw in centen (aantal × prijs − korting), afgerond op de cent. */
    public function totaalCent(): int
    {
        return (int) round($this->aantal * $this->prijs_cent * (1 - $this->korting_procent / 100));
    }
}
