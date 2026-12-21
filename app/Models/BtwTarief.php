<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'naam', 'percentage', 'verlegd', 'actief', 'gripp_id'])]
class BtwTarief extends Model
{
    protected $table = 'btw_tarieven';

    protected function casts(): array
    {
        return [
            'percentage' => 'integer',
            'verlegd' => 'boolean',
            'actief' => 'boolean',
        ];
    }

    public static function metCode(string $code): self
    {
        return static::where('code', $code)->firstOrFail();
    }
}
