<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 4a: klokken. Eén regel per start–stop van een medewerker op een opdracht (uren op de hele opdracht). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klokregels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('opdracht_id')->constrained('opdrachten')->restrictOnDelete();
            $table->dateTime('start');
            $table->dateTime('stop')->nullable();
            $table->boolean('gepauzeerd')->default(false); // gestopt met Pauze: Verder start een nieuwe regel op dezelfde opdracht
            $table->timestamps();
            $table->index(['user_id', 'stop']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klokregels');
    }
};
