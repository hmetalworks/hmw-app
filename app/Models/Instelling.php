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

    /** Standaardwaarden als er (nog) niets is opgeslagen. Bedragen in centen. */
    public const STANDAARD = [
        'kostprijs_per_uur_cent' => 5300,
        'meter_oranje_vanaf_cent' => 8000,
        'meter_groen_vanaf_cent' => 12000,      // ook het doel: "€ x boven/onder € 120 per uur"
        'meter_donkergroen_vanaf_cent' => 15000,
        'meter_max_cent' => 20000,
    ];

    /** Onder dit aantal arbeidsuren geen meter, alleen wat er overblijft. */
    public const MINIMUM_UREN_VOOR_METER = 2;

    /** @var array<string, ?string>|null */
    private static ?array $cache = null;

    public static function geheelGetal(string $sleutel): int
    {
        self::$cache ??= self::query()->pluck('waarde', 'sleutel')->all();

        return (int) (self::$cache[$sleutel] ?? self::STANDAARD[$sleutel] ?? 0);
    }

    /** Tekstinstelling (bijv. de naam onder de offerte). */
    public static function tekst(string $sleutel, string $standaard = ''): string
    {
        self::$cache ??= self::query()->pluck('waarde', 'sleutel')->all();

        return (string) (self::$cache[$sleutel] ?? $standaard);
    }

    public static function zet(string $sleutel, string|int $waarde): void
    {
        self::updateOrCreate(['sleutel' => $sleutel], ['waarde' => (string) $waarde]);
        self::$cache = null;
    }

    public static function vergeet(): void
    {
        self::$cache = null;
    }

    public static function kostprijsPerUur(): int
    {
        return self::geheelGetal('kostprijs_per_uur_cent');
    }

    /** @return array{oranje: int, groen: int, donkergroen: int, max: int} */
    public static function meter(): array
    {
        return [
            'oranje' => self::geheelGetal('meter_oranje_vanaf_cent'),
            'groen' => self::geheelGetal('meter_groen_vanaf_cent'),
            'donkergroen' => self::geheelGetal('meter_donkergroen_vanaf_cent'),
            'max' => self::geheelGetal('meter_max_cent'),
        ];
    }

    /** Het doel per werkuur (= begin van groen). */
    public static function doelPerUur(): int
    {
        return self::meter()['groen'];
    }

    /** Kleur bij een bedrag per werkuur (centen): rood, oranje, groen, donkergroen (grijs = geen score). */
    public static function kleur(?int $perUur): string
    {
        $m = self::meter();

        return match (true) {
            $perUur === null => 'grijs',
            $perUur >= $m['donkergroen'] => 'donkergroen',
            $perUur >= $m['groen'] => 'groen',
            $perUur >= $m['oranje'] => 'oranje',
            default => 'rood',
        };
    }
}
