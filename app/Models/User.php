<?php

namespace App\Models;

use App\Enums\Rol;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'gebruikersnaam', 'rol', 'actief', 'password'])]
#[Hidden(['password', 'remember_token', 'tweestaps_geheim', 'tweestaps_herstelcodes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol' => Rol::class,
            'actief' => 'boolean',
            'tweestaps_geheim' => 'encrypted',
            'tweestaps_herstelcodes' => 'encrypted:array',
            'tweestaps_bevestigd_op' => 'datetime',
            'tweestaps_laatste_tijdstap' => 'integer',
        ];
    }

    public function heeftTweestaps(): bool
    {
        return $this->tweestaps_bevestigd_op !== null && $this->tweestaps_geheim !== null;
    }

    /** E-mailadres of gebruikersnaam, zoals de gebruiker inlogt. */
    public function inlognaam(): string
    {
        return $this->rol->logtInMetEmail() ? (string) $this->email : (string) $this->gebruikersnaam;
    }
}
