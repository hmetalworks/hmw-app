<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 4b: bij waterjet-tijd ook materiaal (RVS, Staal, Alu, Overig) en dikte in mm (Stefan, 27-12-2026). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('waterjettijden', function (Blueprint $table) {
            $table->string('materiaal', 10)->nullable()->after('minuten'); // leeg bij regels van vóór deze stap
            $table->decimal('dikte_mm', 5, 1)->nullable()->after('materiaal');
        });
    }

    public function down(): void
    {
        Schema::table('waterjettijden', function (Blueprint $table) {
            $table->dropColumn(['materiaal', 'dikte_mm']);
        });
    }
};
