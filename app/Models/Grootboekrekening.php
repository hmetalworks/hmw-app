<?php

namespace App\Models;

use App\Enums\DebetCredit;
use App\Enums\GrootboekSoort;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nummer', 'naam', 'soort', 'debet_credit', 'categorie', 'actief', 'gripp_id'])]
class Grootboekrekening extends Model
{
    protected $table = 'grootboekrekeningen';

    protected function casts(): array
    {
        return [
            'soort' => GrootboekSoort::class,
            'debet_credit' => DebetCredit::class,
            'actief' => 'boolean',
        ];
    }

    public function producten(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** "80000 Omzet" */
    public function weergave(): string
    {
        return $this->nummer.' '.$this->naam;
    }
}
