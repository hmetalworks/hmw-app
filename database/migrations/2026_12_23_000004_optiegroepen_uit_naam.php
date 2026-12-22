<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Groepen uit Gripp waarvan de naam met "Optie" begint, worden een optie (Gripp kent geen vinkje).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('offertegroepen')->whereRaw("LOWER(LTRIM(naam)) LIKE 'optie%'")->update(['is_optie' => true]);
    }

    public function down(): void
    {
        // Niet terug te draaien zonder te weten wat met de hand is aangevinkt.
    }
};
