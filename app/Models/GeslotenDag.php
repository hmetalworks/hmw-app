<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Stap 6b: dag dat de zaak dicht is (feestdag, vakantie): 0 uur voor iedereen. */
#[Fillable(['datum', 'omschrijving'])]
class GeslotenDag extends Model
{
    protected $table = 'gesloten_dagen';

    protected function casts(): array
    {
        return ['datum' => 'date'];
    }
}
