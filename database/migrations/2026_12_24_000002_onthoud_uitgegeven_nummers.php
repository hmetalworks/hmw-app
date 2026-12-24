<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Het hoogste nummer dat al bestaat vastleggen, zodat het na verwijderen niet opnieuw wordt uitgegeven.
    public function up(): void
    {
        $nu = now();
        foreach ([
            'laatste_offertenummer' => DB::table('offertes')->where('nummer', '>=', 20000)->max('nummer'),
            'laatste_klantnummer' => DB::table('relaties')->max('klantnummer'),
        ] as $sleutel => $waarde) {
            if ($waarde !== null && ! DB::table('instellingen')->where('sleutel', $sleutel)->exists()) {
                DB::table('instellingen')->insert(['sleutel' => $sleutel, 'waarde' => (string) $waarde, 'created_at' => $nu, 'updated_at' => $nu]);
            }
        }
    }

    public function down(): void
    {
        DB::table('instellingen')->whereIn('sleutel', ['laatste_offertenummer', 'laatste_klantnummer'])->delete();
    }
};
