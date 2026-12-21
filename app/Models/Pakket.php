<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nummer', 'naam', 'omschrijving', 'interne_notitie', 'eenheid_id', 'details_verbergen', 'gearchiveerd', 'gripp_id'])]
class Pakket extends Model
{
    protected $table = 'pakketten';

    protected function casts(): array
    {
        return [
            'nummer' => 'integer',
            'details_verbergen' => 'boolean',
            'gearchiveerd' => 'boolean',
        ];
    }

    /** Regels altijd in de volgorde van het pakket. */
    public function regels(): HasMany
    {
        return $this->hasMany(Pakketregel::class)->orderBy('volgorde');
    }

    public function eenheid(): BelongsTo
    {
        return $this->belongsTo(Eenheid::class);
    }
}
