<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 4b: waterjet-tijd, tussendoor toegevoegd terwijl de klok loopt (mag meerdere keren). Voor de nacalculatie. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waterjettijden', function (Blueprint $table) {
            $table->id();
            $table->foreignId('klokregel_id')->constrained('klokregels')->cascadeOnDelete();
            $table->unsignedSmallInteger('minuten');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waterjettijden');
    }
};
