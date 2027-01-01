<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Verkoopfactuur. Nu alleen het archief uit Gripp (alleen inzien); later ook facturen uit de app (stap 7). */
#[Fillable(['gripp_id', 'nummer', 'datum', 'vervaldatum', 'relatie_id', 'relatie_naam', 'contactpersoon_naam', 'onderwerp',
    'klantreferentie', 'omschrijving', 'status', 'excl_cent', 'incl_cent', 'open_cent', 'opdracht_id', 'pdf_url', 'bron', 'btw_verlegd', 'informer_id', 'gemaakt_door'])]
class Verkoopfactuur extends Model
{
    protected $table = 'verkoopfacturen';

    protected function casts(): array
    {
        return ['datum' => 'date', 'vervaldatum' => 'date', 'excl_cent' => 'integer', 'incl_cent' => 'integer', 'open_cent' => 'integer', 'btw_verlegd' => 'boolean'];
    }

    public function regels(): HasMany
    {
        return $this->hasMany(Verkoopfactuurregel::class)->orderBy('volgorde');
    }

    public function relatie(): BelongsTo
    {
        return $this->belongsTo(Relatie::class);
    }

    public function opdracht(): BelongsTo
    {
        return $this->belongsTo(Opdracht::class);
    }

    /** Pagina van deze factuur in de app: op nummer, of (concept in Informer, nog zonder nummer) op id. */
    public function url(): string
    {
        return $this->nummer ? route('verkoopfacturen.show', $this->nummer) : route('verkoopfacturen.concept', $this);
    }

    public function btwCent(): int
    {
        return $this->incl_cent - $this->excl_cent;
    }

    /** concept | betaald | te laat | open (betaalstatus zoals Gripp die kent; vanaf 2027 komt die uit Informer). */
    public function betaalstatus(): string
    {
        return match (true) {
            $this->status === 'concept' => 'concept',
            $this->open_cent === 0 || ($this->incl_cent < 0 && $this->open_cent >= 0) => 'betaald',
            $this->vervaldatum !== null && $this->vervaldatum->lt(today()) => 'te laat',
            default => 'open',
        };
    }
}
