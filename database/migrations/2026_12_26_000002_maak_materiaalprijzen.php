<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 2e: inkoopprijzen uit Prijsoverzicht.xlsx (platen €/kg, profielen €/m). Bij inlezen wordt alles vervangen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materiaalprijzen', function (Blueprint $table) {
            $table->id();
            $table->string('soort', 10); // plaat of profiel
            $table->string('materiaal', 60);
            $table->string('groep', 80)->nullable(); // bij profielen: Kokers, Hoekprofielen, ...
            $table->string('omschrijving', 300);
            $table->string('dimensies', 80)->nullable();
            $table->decimal('dikte_mm', 8, 2)->nullable();
            $table->decimal('prijs', 10, 4); // € per kg (plaat) of per m (profiel), excl. btw
            $table->date('datum')->nullable();
            $table->string('leverancier', 80)->nullable();
            $table->string('ordernummer', 40)->nullable();
            $table->timestamps();
            $table->index(['soort', 'materiaal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materiaalprijzen');
    }
};
