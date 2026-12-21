<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['nummer', 'naam', 'omschrijving', 'eenheid_id', 'verkoopprijs_cent', 'inkoopprijs_cent',
    'btw_tarief_id', 'grootboekrekening_id', 'interne_notitie', 'gearchiveerd', 'gripp_id'])]
class Product extends Model
{
    protected $table = 'producten';

    protected function casts(): array
    {
        return [
            'nummer' => 'integer',
            'verkoopprijs_cent' => 'integer',
            'inkoopprijs_cent' => 'integer',
            'gearchiveerd' => 'boolean',
        ];
    }

    public function eenheid(): BelongsTo
    {
        return $this->belongsTo(Eenheid::class);
    }

    public function btwTarief(): BelongsTo
    {
        return $this->belongsTo(BtwTarief::class);
    }

    public function grootboekrekening(): BelongsTo
    {
        return $this->belongsTo(Grootboekrekening::class);
    }
}
