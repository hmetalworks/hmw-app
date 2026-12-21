<?php

namespace App\Models;

use App\Enums\Aanhef;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['relatie_id', 'aanhef', 'voornaam', 'tussenvoegsel', 'achternaam', 'functie', 'afdeling',
    'email', 'telefoon', 'mobiel', 'tonen_op_relatiekaart', 'actief', 'gripp_id'])]
class Contactpersoon extends Model
{
    protected $table = 'contactpersonen';

    protected function casts(): array
    {
        return [
            'aanhef' => Aanhef::class,
            'tonen_op_relatiekaart' => 'boolean',
            'actief' => 'boolean',
        ];
    }

    public function relatie(): BelongsTo
    {
        return $this->belongsTo(Relatie::class);
    }

    /** "Jan van Dijk" */
    public function volledigeNaam(): string
    {
        return implode(' ', array_filter([$this->voornaam, $this->tussenvoegsel, $this->achternaam]));
    }
}
