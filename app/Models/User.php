<?php

namespace App\Models;

use App\Enums\Rol;
use App\Enums\Soort;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'gebruikersnaam', 'rol', 'actief', 'soort', 'notitie', 'password'])]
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
            'soort' => Soort::class,
            'tweestaps_geheim' => 'encrypted',
            'tweestaps_herstelcodes' => 'encrypted:array',
            'tweestaps_bevestigd_op' => 'datetime',
            'tweestaps_laatste_tijdstap' => 'integer',
        ];
    }

    /** Opdrachten waaraan deze persoon gekoppeld is (Medewerkers in de opdracht). */
    public function opdrachten(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Opdracht::class, 'opdracht_medewerker');
    }

    /**
     * Stap 4d: Mijn dag. Open opdrachten waaraan de medewerker gekoppeld is, vroegste leverdatum eerst.
     * Na stap 6 (planning): de klussen waarop Iwan hem vandaag heeft ingedeeld.
     */
    public function mijnOpdrachten(): \Illuminate\Support\Collection
    {
        return $this->opdrachten()->whereNull('gearchiveerd_op')->whereNull('gereed_op')
            ->orderByRaw('leverdatum is null')->orderBy('leverdatum')->orderBy('nummer')->get();
    }

    /** Stap 4: de klok die nu loopt (hooguit één per persoon). */
    public function lopendeKlok(): ?Klokregel
    {
        return Klokregel::where('user_id', $this->id)->lopend()->with('opdracht')->latest('start')->first();
    }

    /** Stap 4: vandaag op Pauze gezet en nog niet verder gegaan (alleen als er geen klok loopt). */
    public function gepauzeerdeKlok(): ?Klokregel
    {
        return Klokregel::where('user_id', $this->id)->where('gepauzeerd', true)->where('stop', '>=', today())
            ->with('opdracht')->latest('stop')->first();
    }

    public function heeftTweestaps(): bool
    {
        return $this->tweestaps_bevestigd_op !== null && $this->tweestaps_geheim !== null;
    }

    /**
     * Mag deze gebruiker de andere gebruiker beheren?
     * Kantoor: iedereen. Werkplaats: alleen medewerkers. Medewerker: niemand.
     */
    public function magBeheren(User $ander): bool
    {
        return match ($this->rol) {
            Rol::Kantoor => true,
            Rol::Werkplaats => $ander->rol === Rol::Medewerker,
            Rol::Medewerker => false,
        };
    }

    /** @return list<Rol> rollen die deze gebruiker mag aanmaken */
    public function magRollenAanmaken(): array
    {
        return match ($this->rol) {
            Rol::Kantoor => Rol::cases(),
            Rol::Werkplaats => [Rol::Medewerker],
            Rol::Medewerker => [],
        };
    }

    /** E-mailadres of gebruikersnaam, zoals de gebruiker inlogt. */
    public function inlognaam(): string
    {
        return $this->rol->logtInMetEmail() ? (string) $this->email : (string) $this->gebruikersnaam;
    }
}
