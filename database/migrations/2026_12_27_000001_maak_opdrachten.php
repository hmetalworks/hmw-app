<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stap 3.1: opdrachten. Groepen en regels gebruiken dezelfde tabellen als offertes (zelfde rekenwerk en scherm):
 * een groep hoort bij een offerte óf bij een opdracht.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opdrachten', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('nummer')->unique();           // zelfde reeks als offertes; uit offerte 20012 → opdracht 20012
            $table->foreignId('offerte_id')->nullable()->constrained('offertes')->nullOnDelete();
            $table->foreignId('relatie_id')->nullable()->constrained('relaties')->nullOnDelete();
            $table->string('relatie_naam')->nullable();
            $table->foreignId('contactpersoon_id')->nullable()->constrained('contactpersonen')->nullOnDelete();
            $table->string('contactpersoon_naam')->nullable();
            $table->string('onderwerp');
            $table->string('klantreferentie')->nullable();
            $table->date('datum');
            $table->date('leverdatum')->nullable();
            $table->string('map', 500)->nullable();                // map met tekeningen (pad of link)
            $table->string('factureren_op', 12)->default('vast');  // vast, nacalculatie, delen
            $table->text('omschrijving')->nullable();
            $table->timestamp('gearchiveerd_op')->nullable();
            $table->unsignedInteger('gripp_id')->nullable()->unique();
            $table->timestamps();

            $table->index('onderwerp');
        });

        Schema::create('opdracht_medewerker', function (Blueprint $table) {
            $table->foreignId('opdracht_id')->constrained('opdrachten')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['opdracht_id', 'user_id']);
        });

        Schema::table('offertegroepen', function (Blueprint $table) {
            $table->unsignedBigInteger('offerte_id')->nullable()->change();
            $table->foreignId('opdracht_id')->nullable()->after('offerte_id')->constrained('opdrachten')->cascadeOnDelete();
            $table->index(['opdracht_id', 'volgorde']);
        });
    }

    public function down(): void
    {
        Schema::table('offertegroepen', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opdracht_id');
        });
        Schema::dropIfExists('opdracht_medewerker');
        Schema::dropIfExists('opdrachten');
    }
};
