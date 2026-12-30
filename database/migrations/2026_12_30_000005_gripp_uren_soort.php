<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * In Gripp wordt waterjet-tijd ook als "uren" geschreven, maar in minuten (regel Waterjet snijden). Die apart houden.
 * De al opgehaalde Gripp-uren opnieuw ophalen (bij de volgende sync), dan krijgen ze de juiste soort.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gripp_uren', function (Blueprint $table) {
            $table->string('soort', 10)->default('uren')->after('uren'); // uren | waterjet (minuten)
        });
        DB::table('gripp_uren')->delete();
        DB::table('opdrachten')->update(['gripp_uren_op' => null]);
    }

    public function down(): void
    {
        Schema::table('gripp_uren', fn (Blueprint $table) => $table->dropColumn('soort'));
    }
};
