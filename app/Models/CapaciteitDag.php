<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Stap 6b: afwijking van de standaard op één dag (eerder weg, vrij, extra). */
#[Fillable(['capaciteit_mens_id', 'datum', 'uren'])]
class CapaciteitDag extends Model
{
    protected $table = 'capaciteit_dagen';

    protected function casts(): array
    {
        return ['datum' => 'date', 'uren' => 'float'];
    }
}
