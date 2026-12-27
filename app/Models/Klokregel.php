<?php

namespace App\Models;

use App\Klokken\Pauzes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stap 4a: een keer klokken (start–stop) van een medewerker op een opdracht. Lopend als stop leeg is. */
#[Fillable(['user_id', 'opdracht_id', 'start', 'stop', 'gepauzeerd'])]
class Klokregel extends Model
{
    protected $table = 'klokregels';

    protected function casts(): array
    {
        return ['start' => 'datetime', 'stop' => 'datetime', 'gepauzeerd' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function opdracht(): BelongsTo
    {
        return $this->belongsTo(Opdracht::class);
    }

    public function scopeLopend(Builder $query): void
    {
        $query->whereNull('stop');
    }

    public function isLopend(): bool
    {
        return $this->stop === null;
    }

    /** Netto minuten (pauzes eraf); een lopende klok telt tot nu. */
    public function minuten(): int
    {
        return Pauzes::gewerkt($this->start, $this->stop ?? now());
    }

    public function pauzeMinuten(): int
    {
        return Pauzes::minuten($this->start, $this->stop ?? now());
    }
}
