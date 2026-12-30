<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stap 6c: uren van een klus bij een medewerker op een dag. */
#[Fillable(['opdracht_id', 'capaciteit_mens_id', 'datum', 'uren'])]
class Verdeling extends Model
{
    protected $table = 'verdelingen';

    protected function casts(): array
    {
        return ['datum' => 'date', 'uren' => 'float'];
    }

    public function opdracht(): BelongsTo
    {
        return $this->belongsTo(Opdracht::class);
    }

    public function mens(): BelongsTo
    {
        return $this->belongsTo(CapaciteitMens::class, 'capaciteit_mens_id');
    }
}
