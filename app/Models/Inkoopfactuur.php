<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Inkoopfactuur (alleen inzien): het Gripp-archief tot en met 2026, en vanaf 2027 wat in Informer is ingeboekt. */
#[Fillable(['bron', 'informer_id', 'informer_url', 'gripp_id', 'nummer', 'boekstuk', 'datum', 'vervaldatum', 'relatie_id', 'relatie_naam', 'onderwerp', 'omschrijving',
    'fase', 'excl_cent', 'incl_cent', 'open_cent'])]
class Inkoopfactuur extends Model
{
    protected $table = 'inkoopfacturen';

    protected function casts(): array
    {
        return ['datum' => 'date', 'vervaldatum' => 'date', 'excl_cent' => 'integer', 'incl_cent' => 'integer', 'open_cent' => 'integer'];
    }

    public function regels(): HasMany
    {
        return $this->hasMany(Inkoopfactuurregel::class)->orderBy('volgorde');
    }

    public function bijlagen(): HasMany
    {
        return $this->hasMany(Inkoopfactuurbijlage::class)->orderBy('id');
    }

    public function relatie(): BelongsTo
    {
        return $this->belongsTo(Relatie::class);
    }

    public function btwCent(): int
    {
        return $this->incl_cent - $this->excl_cent;
    }

    /** betaald | te laat | open */
    public function betaalstatus(): string
    {
        return match (true) {
            $this->open_cent === 0 || ($this->incl_cent < 0 && $this->open_cent >= 0) => 'betaald',
            $this->vervaldatum !== null && $this->vervaldatum->lt(today()) => 'te laat',
            default => 'open',
        };
    }
}
