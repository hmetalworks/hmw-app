<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['inkoopfactuur_id', 'volgorde', 'naam', 'omschrijving', 'aantal', 'prijs_cent', 'korting_procent', 'btw_procent', 'grootboek', 'grootboek_naam', 'opdracht_id'])]
class Inkoopfactuurregel extends Model
{
    protected $table = 'inkoopfactuurregels';

    protected function casts(): array
    {
        return ['aantal' => 'float', 'prijs_cent' => 'integer', 'korting_procent' => 'float', 'btw_procent' => 'float'];
    }

    public function opdracht(): BelongsTo
    {
        return $this->belongsTo(Opdracht::class);
    }

    public function totaalCent(): int
    {
        return (int) round($this->aantal * $this->prijs_cent * (1 - $this->korting_procent / 100));
    }
}
