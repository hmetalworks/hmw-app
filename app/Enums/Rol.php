<?php

namespace App\Enums;

enum Rol: string
{
    case Kantoor = 'kantoor';
    case Werkplaats = 'werkplaats';
    case Medewerker = 'medewerker';

    public function label(): string
    {
        return match ($this) {
            self::Kantoor => 'Kantoor',
            self::Werkplaats => 'Werkplaats',
            self::Medewerker => 'Medewerker',
        };
    }

    /** Hoe lang je ingelogd blijft voordat je opnieuw moet inloggen. */
    public function maxIngelogdDagen(): int
    {
        return match ($this) {
            self::Kantoor => 7,
            self::Werkplaats => 30,
            self::Medewerker => 365,
        };
    }

    /** Kantoor moet altijd een code uit de app invullen. */
    public function vereistTweestaps(): bool
    {
        return $this === self::Kantoor;
    }

    /** Kantoor logt in met e-mailadres, de rest met gebruikersnaam. */
    public function logtInMetEmail(): bool
    {
        return $this === self::Kantoor;
    }

    public function startRoute(): string
    {
        return match ($this) {
            self::Kantoor => 'kantoor.start',
            self::Werkplaats => 'werkplaats.start',
            self::Medewerker => 'medewerker.start',
        };
    }

    /** @return array<string, string> waarde => label */
    public static function keuzes(): array
    {
        $keuzes = [];
        foreach (self::cases() as $rol) {
            $keuzes[$rol->value] = $rol->label();
        }

        return $keuzes;
    }
}
