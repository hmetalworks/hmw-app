<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offertes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('nummer')->unique();
            $table->foreignId('relatie_id')->nullable()->constrained('relaties')->nullOnDelete();
            $table->string('relatie_naam')->nullable();          // vastgelegd zoals op de offerte
            $table->foreignId('contactpersoon_id')->nullable()->constrained('contactpersonen')->nullOnDelete();
            $table->string('contactpersoon_naam')->nullable();
            $table->string('onderwerp');
            $table->string('klantreferentie')->nullable();
            $table->date('datum');
            $table->unsignedSmallInteger('geldig_dagen')->default(30);
            $table->string('status', 12)->default('concept');   // concept, verzonden, akkoord, afgewezen
            $table->text('omschrijving')->nullable();
            // Totalen zoals Gripp ze gaf: alleen om na te rekenen.
            $table->bigInteger('gripp_totaal_excl_cent')->nullable();
            $table->bigInteger('gripp_totaal_incl_cent')->nullable();
            $table->string('gripp_status')->nullable();
            $table->unsignedInteger('gripp_id')->nullable()->unique();
            $table->timestamps();

            $table->index('datum');
            $table->index('onderwerp');
        });

        Schema::create('offertegroepen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offerte_id')->constrained('offertes')->cascadeOnDelete();
            $table->unsignedSmallInteger('volgorde');
            $table->string('naam')->nullable();
            $table->text('omschrijving')->nullable();             // beknopte omschrijving voor de klant
            $table->decimal('aantal', 22, 12)->default(1);
            $table->boolean('is_optie')->default(false);
            $table->unsignedInteger('pakket_nummer')->nullable(); // waarmee de groep gestart is
            $table->unsignedInteger('gripp_id')->nullable();
            $table->timestamps();

            $table->index(['offerte_id', 'volgorde']);
        });

        // Regels als kopie: product, prijzen en eenheid zoals ze op de offerte stonden.
        Schema::create('offerteregels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offertegroep_id')->constrained('offertegroepen')->cascadeOnDelete();
            $table->unsignedSmallInteger('volgorde');
            $table->foreignId('product_id')->nullable()->constrained('producten')->nullOnDelete();
            $table->unsignedInteger('product_nummer')->nullable();
            $table->string('product_naam')->nullable();
            $table->text('omschrijving')->nullable();
            $table->decimal('aantal', 22, 12)->default(0);         // Gripp rekent met veel decimalen
            $table->string('eenheid', 30)->nullable();
            $table->integer('verkoopprijs_cent')->default(0);
            $table->integer('inkoopprijs_cent')->default(0);
            $table->decimal('korting_procent', 5, 2)->default(0);
            $table->unsignedTinyInteger('btw_procent')->default(21);
            $table->unsignedInteger('gripp_id')->nullable();
            $table->timestamps();

            $table->index(['offertegroep_id', 'volgorde']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offerteregels');
        Schema::dropIfExists('offertegroepen');
        Schema::dropIfExists('offertes');
    }
};
