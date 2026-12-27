<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stap 4b: minuten waterjet, toegevoegd bij een klokregel (komt in de nacalculatie bij Waterjet snijden). */
#[Fillable(['klokregel_id', 'minuten', 'materiaal', 'dikte_mm'])]
class Waterjettijd extends Model
{
    protected $table = 'waterjettijden';

    /** Keuzes op het scherm (Stefan, 27-12-2026). */
    public const MATERIALEN = ['RVS', 'Staal', 'Alu', 'Overig'];

    /** Tot 5 mm komt het meest voor; dikker via Anders (Stefan, 27-12-2026: niet scrollen). */
    public const DIKTES = ['1', '1.5', '2', '3', '4', '5'];

    protected function casts(): array
    {
        return ['minuten' => 'integer', 'dikte_mm' => 'decimal:1'];
    }

    /** Bijv. "RVS 3 mm" of "Staal 1,5 mm"; leeg bij oude regels. */
    public function soortTekst(): string
    {
        if (! $this->materiaal) {
            return '';
        }

        return trim($this->materiaal.($this->dikte_mm !== null ? ' '.\App\Support\Bedrag::getal($this->dikte_mm, 1).' mm' : ''));
    }

    /** Bijv. "12 min · RVS 3 mm". */
    public function tekst(): string
    {
        return $this->minuten.' min'.($this->soortTekst() ? ' · '.$this->soortTekst() : '');
    }

    public function klokregel(): BelongsTo
    {
        return $this->belongsTo(Klokregel::class);
    }
}
