<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Een wijziging van geklokte tijd, met de oude waarde (spec 05: wie, wanneer, wat was het). */
#[Fillable(['klokregel_id', 'user_id', 'soort', 'oud_start', 'oud_stop', 'nieuw_start', 'nieuw_stop',
    'oud_opdracht_id', 'nieuw_opdracht_id', 'reden'])]
class Klokcorrectie extends Model
{
    protected $table = 'klokcorrecties';

    protected function casts(): array
    {
        return ['oud_start' => 'datetime', 'oud_stop' => 'datetime', 'nieuw_start' => 'datetime', 'nieuw_stop' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function oudeOpdracht(): BelongsTo
    {
        return $this->belongsTo(Opdracht::class, 'oud_opdracht_id');
    }

    /** Eén regel voor op het scherm, bijv. "Aangepast 27-12 13:20 door Iwan: was 07:30–11:45 op 20001 · vergeten te stoppen". */
    public function tekst(): string
    {
        $wanneer = $this->created_at->format('d-m H:i').' door '.$this->user->name;
        $was = 'was '.$this->oud_start->format('H:i').'–'.($this->oud_stop?->format('H:i') ?? 'loopt');
        if ($this->oud_opdracht_id && $this->oud_opdracht_id !== $this->nieuw_opdracht_id) {
            $was .= ' op '.($this->oudeOpdracht?->nummer ?? '?');
        }
        $tekst = match ($this->soort) {
            'toegevoegd' => 'Toegevoegd '.$wanneer,
            'verwijderd' => 'Weggehaald '.$wanneer.': '.$was,
            default => 'Aangepast '.$wanneer.': '.$was,
        };

        return $tekst.($this->reden ? ' · '.$this->reden : '');
    }
}
