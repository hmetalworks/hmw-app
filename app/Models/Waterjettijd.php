<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stap 4b: minuten waterjet, toegevoegd bij een klokregel (komt in de nacalculatie bij Waterjet snijden). */
#[Fillable(['klokregel_id', 'minuten'])]
class Waterjettijd extends Model
{
    protected $table = 'waterjettijden';

    protected function casts(): array
    {
        return ['minuten' => 'integer'];
    }

    public function klokregel(): BelongsTo
    {
        return $this->belongsTo(Klokregel::class);
    }
}
