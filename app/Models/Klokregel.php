<?php

namespace App\Models;

use App\Klokken\Pauzes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stap 4a: een keer klokken (start–stop) van een medewerker op een opdracht. Lopend als stop leeg is. */
#[Fillable(['user_id', 'opdracht_id', 'start', 'stop', 'gepauzeerd', 'opmerking'])]
class Klokregel extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes;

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

    /** Wijzigingen, nieuwste eerst. */
    public function correcties(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Klokcorrectie::class)->latest('id');
    }

    /**
     * De medewerker mag zijn eigen gestopte tijd van de laatste 7 dagen wijzigen (Stefan, 27-12-2026),
     * zolang Iwan hem nog niet heeft goedgekeurd (goedkeuren komt in stap 5).
     */
    public function magWijzigenDoor(User $user): bool
    {
        return $this->user_id === $user->id && ! $this->isLopend() && $this->start >= self::wijzigenVanaf() && ! $this->isVastgelegd();
    }

    /** Stap 5c: de opdracht is gereed gemeld; de uren zijn goedgekeurd en liggen vast. */
    public function isVastgelegd(): bool
    {
        return (bool) $this->opdracht?->isGereed();
    }

    public static function wijzigenVanaf(): \Carbon\CarbonInterface
    {
        return today()->subDays(6);
    }

    /** Stap 4b: waterjet-tijd bij deze klokregel. */
    public function waterjet(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Waterjettijd::class);
    }

    public function waterjetMinuten(): int
    {
        return (int) $this->waterjet->sum('minuten');
    }

    /** Stap 4c: foto's bij de opmerking. */
    public function fotos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Klokfoto::class)->orderBy('id');
    }

    /** Opmerking en foto's: de eigen medewerker binnen 7 dagen (zelfde regel als tijd wijzigen). */
    public function magOpmerkingDoor(User $user): bool
    {
        return $this->magWijzigenDoor($user);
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
