<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'gebruiker', 'actie', 'omschrijving'])]
class Logregel extends Model
{
    public const BEWAARDAGEN = 60;

    protected $table = 'logboek';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** Schrijf een regel en ruim meteen alles ouder dan 60 dagen op (geen geplande taak nodig). */
    public static function schrijf(string $actie, string $omschrijving): self
    {
        static::where('created_at', '<', now()->subDays(self::BEWAARDAGEN))->delete();
        $gebruiker = auth()->user();

        return static::create([
            'user_id' => $gebruiker?->id,
            'gebruiker' => $gebruiker?->name ?? 'onbekend',
            'actie' => $actie,
            'omschrijving' => mb_substr($omschrijving, 0, 500),
        ]);
    }

    public static function recent()
    {
        return static::where('created_at', '>=', now()->subDays(self::BEWAARDAGEN))->latest('created_at')->latest('id')->get();
    }
}
