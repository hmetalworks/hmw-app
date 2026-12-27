<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 4c: opmerking (en foto's) na stop. Stefan en Iwan zien ze bij de opdracht. Foto's in storage, niet in git. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('klokregels', function (Blueprint $table) {
            $table->text('opmerking')->nullable()->after('gepauzeerd');
        });
        Schema::create('klokfotos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('klokregel_id')->constrained('klokregels')->cascadeOnDelete();
            $table->string('pad', 255);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klokfotos');
        Schema::table('klokregels', function (Blueprint $table) {
            $table->dropColumn('opmerking');
        });
    }
};
