<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stap 6b: capaciteit per medewerker per dag (spec 01 §3). Eigen lijst met namen, nergens aan gekoppeld (geen inlog nodig,
 * Stefan 27-12-2026): standaard per weekdag, afwijking per dag, en dagen dat de zaak dicht is.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capaciteit_mensen', function (Blueprint $table) {
            $table->id();
            $table->string('naam', 60);
            $table->string('soort', 10)->default('vast'); // vast / zzp
            $table->string('notitie', 100)->nullable();
            foreach ([1, 2, 3, 4, 5] as $d) {
                $table->decimal("standaard_{$d}", 4, 2)->default($d === 5 ? 5.7 : 7.7); // ISO-weekdag 1 = maandag
            }
            $table->unsignedSmallInteger('volgorde')->default(0);
            $table->boolean('actief')->default(true);
            $table->timestamps();
        });

        Schema::create('capaciteit_dagen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capaciteit_mens_id')->constrained('capaciteit_mensen')->cascadeOnDelete();
            $table->date('datum');
            $table->decimal('uren', 4, 2);
            $table->timestamps();
            $table->unique(['capaciteit_mens_id', 'datum']);
        });

        Schema::create('gesloten_dagen', function (Blueprint $table) {
            $table->id();
            $table->date('datum')->unique();
            $table->string('omschrijving', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gesloten_dagen');
        Schema::dropIfExists('capaciteit_dagen');
        Schema::dropIfExists('capaciteit_mensen');
    }
};
