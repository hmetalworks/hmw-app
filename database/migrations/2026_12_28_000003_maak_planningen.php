<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 6a: planning per werkweek (spec 01): per opdracht per ISO-week het aantal geplande uren. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planningen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opdracht_id')->constrained('opdrachten')->cascadeOnDelete();
            $table->unsignedSmallInteger('jaar');   // ISO-weekjaar
            $table->unsignedTinyInteger('week');    // ISO-week 1–53
            $table->decimal('uren', 6, 2);
            $table->timestamps();
            $table->unique(['opdracht_id', 'jaar', 'week']);
            $table->index(['jaar', 'week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planningen');
    }
};
