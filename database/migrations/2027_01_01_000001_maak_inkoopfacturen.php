<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Archief inkoopfacturen uit Gripp (alle jaren, alleen inzien), met de bijlagen (PDF/foto) als bestand op de server,
 * zodat ze blijven als Gripp wordt opgezegd. Nieuwe inkoopfacturen boekt Stefan in Informer. Bedragen in centen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inkoopfacturen', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('gripp_id')->unique();
            $table->string('nummer', 100)->nullable()->index();      // factuurnummer van de leverancier
            $table->unsignedBigInteger('boekstuk')->nullable();
            $table->date('datum')->index();
            $table->date('vervaldatum')->nullable();
            $table->foreignId('relatie_id')->nullable()->constrained('relaties')->nullOnDelete();
            $table->string('relatie_naam')->nullable();
            $table->string('onderwerp')->nullable();
            $table->text('omschrijving')->nullable();
            $table->string('fase', 20)->nullable();                   // concept, controle, akkoord, verwerkt, in de wacht
            $table->bigInteger('excl_cent')->default(0);
            $table->bigInteger('incl_cent')->default(0);
            $table->bigInteger('open_cent')->default(0);
            $table->timestamps();
        });
        Schema::create('inkoopfactuurregels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inkoopfactuur_id')->constrained('inkoopfacturen')->cascadeOnDelete();
            $table->unsignedInteger('volgorde');
            $table->string('naam')->nullable();
            $table->text('omschrijving')->nullable();
            $table->decimal('aantal', 14, 4)->default(0);
            $table->bigInteger('prijs_cent')->default(0);
            $table->decimal('korting_procent', 5, 2)->default(0);
            $table->decimal('btw_procent', 5, 2)->default(21);
            $table->string('grootboek', 20)->nullable();
            $table->string('grootboek_naam')->nullable();
            $table->foreignId('opdracht_id')->nullable()->constrained('opdrachten')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('inkoopfactuurbijlagen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inkoopfactuur_id')->constrained('inkoopfacturen')->cascadeOnDelete();
            $table->unsignedBigInteger('gripp_id')->unique();
            $table->string('naam');
            $table->string('pad')->nullable();                        // op de server (storage/app/private); leeg = nog niet opgehaald
            $table->unsignedBigInteger('grootte')->nullable();
            $table->string('fout')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inkoopfactuurbijlagen');
        Schema::dropIfExists('inkoopfactuurregels');
        Schema::dropIfExists('inkoopfacturen');
    }
};
