<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bijlage (PDF/foto) van een inkoopfactuur, als bestand op de server (storage/app/private/inkoopfacturen). */
#[Fillable(['inkoopfactuur_id', 'gripp_id', 'naam', 'pad', 'grootte', 'fout'])]
class Inkoopfactuurbijlage extends Model
{
    protected $table = 'inkoopfactuurbijlagen';

    public function inkoopfactuur(): BelongsTo
    {
        return $this->belongsTo(Inkoopfactuur::class);
    }
}
