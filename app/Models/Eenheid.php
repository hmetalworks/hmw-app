<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['naam', 'gripp_id'])]
class Eenheid extends Model
{
    protected $table = 'eenheden';

    public static function metNaam(string $naam): self
    {
        return static::where('naam', $naam)->firstOrFail();
    }
}
