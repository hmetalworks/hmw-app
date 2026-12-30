<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Stap 6b: iemand in de capaciteit (vast of zzp), los van de inlog. */
#[Fillable(['naam', 'soort', 'notitie', 'user_id', 'standaard_1', 'standaard_2', 'standaard_3', 'standaard_4', 'standaard_5', 'volgorde', 'actief'])]
class CapaciteitMens extends Model
{
    protected $table = 'capaciteit_mensen';

    protected function casts(): array
    {
        return ['actief' => 'boolean', 'standaard_1' => 'float', 'standaard_2' => 'float', 'standaard_3' => 'float',
            'standaard_4' => 'float', 'standaard_5' => 'float'];
    }

    public function dagen(): HasMany
    {
        return $this->hasMany(CapaciteitDag::class);
    }

    /** Standaard voor een ISO-weekdag (1 = maandag); weekend 0. */
    public function standaard(int $weekdag): float
    {
        return $weekdag >= 1 && $weekdag <= 5 ? (float) $this->{"standaard_{$weekdag}"} : 0.0;
    }
}
