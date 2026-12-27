<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Stap 4c: foto bij een opmerking na stop (bestand in storage/app/private/klokfotos, niet in git). */
#[Fillable(['klokregel_id', 'pad'])]
class Klokfoto extends Model
{
    protected $table = 'klokfotos';

    protected static function booted(): void
    {
        static::deleted(fn (Klokfoto $foto) => Storage::disk('local')->delete($foto->pad));
    }

    public function klokregel(): BelongsTo
    {
        return $this->belongsTo(Klokregel::class);
    }
}
