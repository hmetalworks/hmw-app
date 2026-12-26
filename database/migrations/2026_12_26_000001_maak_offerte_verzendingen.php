<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 2d: elke keer dat een offerte gemaild is, met de PDF zoals hij verstuurd is (in storage, niet in de database). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offerte_verzendingen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offerte_id')->constrained('offertes')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('verzonden_door');
            $table->string('aan', 500);
            $table->string('cc', 500)->nullable();
            $table->string('onderwerp', 300);
            $table->text('tekst');
            $table->string('taal', 2)->default('nl');
            $table->string('pdf_pad');
            $table->boolean('test')->default(false); // testomgeving: ging naar het testadres, niet naar de klant
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offerte_verzendingen');
    }
};
