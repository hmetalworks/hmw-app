<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Graadmeter: grenzen per werkuur (centen). Vervangt "normaal tarief".
 */
return new class extends Migration
{
    private const GRENZEN = [
        'meter_oranje_vanaf_cent' => '8000',
        'meter_groen_vanaf_cent' => '12000',
        'meter_donkergroen_vanaf_cent' => '15000',
        'meter_max_cent' => '20000',
    ];

    public function up(): void
    {
        $nu = now();
        foreach (self::GRENZEN as $sleutel => $waarde) {
            DB::table('instellingen')->updateOrInsert(['sleutel' => $sleutel], ['waarde' => $waarde, 'created_at' => $nu, 'updated_at' => $nu]);
        }
        DB::table('instellingen')->where('sleutel', 'normaal_tarief_cent')->delete();
    }

    public function down(): void
    {
        DB::table('instellingen')->whereIn('sleutel', array_keys(self::GRENZEN))->delete();
        DB::table('instellingen')->insert(['sleutel' => 'normaal_tarief_cent', 'waarde' => '8500', 'created_at' => now(), 'updated_at' => now()]);
    }
};
