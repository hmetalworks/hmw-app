<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Instellingen die Kantoor zelf aanpast (scherm Instellingen).
 */
#[Fillable(['sleutel', 'waarde'])]
class Instelling extends Model
{
    protected $table = 'instellingen';

    /** Standaardwaarden als er (nog) niets is opgeslagen. */
    public const STANDAARD = [
        'kostprijs_per_uur_cent' => 5300,
        'normaal_tarief_cent' => 8500,
    ];

    /** @var array<string, ?string>|null */
    private static ?array $cache = null;

    public static function geheelGetal(string $sleutel): int
    {
        self::$cache ??= self::query()->pluck('waarde', 'sleutel')->all();

        return (int) (self::$cache[$sleutel] ?? self::STANDAARD[$sleutel] ?? 0);
    }

    public static function zet(string $sleutel, string|int $waarde): void
    {
        self::updateOrCreate(['sleutel' => $sleutel], ['waarde' => (string) $waarde]);
        self::$cache = null;
    }

    public static function kostprijsPerUur(): int
    {
        return self::geheelGetal('kostprijs_per_uur_cent');
    }

    public static function normaalTarief(): int
    {
        return self::geheelGetal('normaal_tarief_cent');
    }

    /**
     * Kleur bij een bedrag per werkuur (centen):
     * rood = onder kostprijs (verlies), oranje = tussen kostprijs en normaal tarief, groen = vanaf normaal tarief.
     */
    public static function kleur(?int $perUur): string
    {
        return match (true) {
            $perUur === null => 'grijs',
            $perUur >= self::normaalTarief() => 'groen',
            $perUur >= self::kostprijsPerUur() => 'oranje',
            default => 'rood',
        };
    }

    public static function vergeet(): void
    {
        self::$cache = null;
    }
}
