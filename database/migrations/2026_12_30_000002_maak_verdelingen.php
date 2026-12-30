<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 6c: verdeling per medewerker (spec 01 §4): uren van een klus bij iemand op een dag. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verdelingen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opdracht_id')->constrained('opdrachten')->cascadeOnDelete();
            $table->foreignId('capaciteit_mens_id')->constrained('capaciteit_mensen')->cascadeOnDelete();
            $table->date('datum');
            $table->decimal('uren', 5, 2);
            $table->timestamps();
            $table->unique(['opdracht_id', 'capaciteit_mens_id', 'datum']);
            $table->index('datum');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verdelingen');
    }
};
