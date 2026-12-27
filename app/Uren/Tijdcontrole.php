<?php

namespace App\Uren;

use App\Models\Klokregel;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/** Controles bij het wijzigen of toevoegen van geklokte tijd (Mijn uren én Uren controleren). */
class Tijdcontrole
{
    /** @throws ValidationException */
    public static function controleer(int $userId, Carbon $start, Carbon $stop, ?int $negeerId = null, string $hint = 'Pas die eerst aan.'): void
    {
        if ($stop <= $start) {
            throw ValidationException::withMessages(['stop' => 'De eindtijd moet na de begintijd liggen.']);
        }
        if ($stop > now()) {
            throw ValidationException::withMessages(['stop' => 'Je kunt geen tijd in de toekomst invullen.']);
        }
        $overlap = Klokregel::where('user_id', $userId)
            ->when($negeerId, fn ($q) => $q->whereKeyNot($negeerId))
            ->where('start', '<', $stop)
            ->where(fn ($q) => $q->whereNull('stop')->orWhere('stop', '>', $start))
            ->with('opdracht')->first();
        if ($overlap) {
            throw ValidationException::withMessages(['start' => 'Dit valt over een andere tijd heen: '.$overlap->opdracht->nummer.', '
                .$overlap->start->format('H:i').'–'.($overlap->stop?->format('H:i') ?? 'loopt').'. '.$hint]);
        }
    }
}
