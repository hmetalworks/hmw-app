<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pakket_id', 'volgorde', 'product_id', 'omschrijving', 'aantal', 'eenheid_id',
    'verkoopprijs_cent', 'inkoopprijs_cent', 'korting_procent', 'gripp_id'])]
class Pakketregel extends Model
{
    protected $table = 'pakketregels';

    protected function casts(): array
    {
        return [
            'volgorde' => 'integer',
            'aantal' => 'decimal:2',
            'verkoopprijs_cent' => 'integer',
            'inkoopprijs_cent' => 'integer',
            'korting_procent' => 'decimal:2',
        ];
    }

    public function pakket(): BelongsTo
    {
        return $this->belongsTo(Pakket::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function eenheid(): BelongsTo
    {
        return $this->belongsTo(Eenheid::class);
    }
}
