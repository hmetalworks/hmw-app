<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Een wijziging van geklokte tijd, met de oude waarde (spec 05: wie, wanneer, wat was het). */
#[Fillable(['klokregel_id', 'user_id', 'oud_start', 'oud_stop', 'nieuw_start', 'nieuw_stop', 'reden'])]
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
}
