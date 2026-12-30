<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Uren die in Gripp op een opdracht zijn geschreven (alleen inzien). */
#[Fillable(['gripp_id', 'opdracht_id', 'datum', 'uren', 'soort'])]
class GrippUur extends Model
{
    protected $table = 'gripp_uren';

    protected function casts(): array
    {
        return ['datum' => 'date', 'uren' => 'float'];
    }

    public function opdracht(): BelongsTo
    {
        return $this->belongsTo(Opdracht::class);
    }
}
