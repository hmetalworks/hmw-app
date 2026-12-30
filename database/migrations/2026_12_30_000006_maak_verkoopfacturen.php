<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Archief verkoopfacturen uit Gripp (alle jaren, alleen inzien). Bedragen in centen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verkoopfacturen', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('gripp_id')->nullable()->unique();
            $table->unsignedInteger('nummer')->index();
            $table->date('datum')->index();
            $table->date('vervaldatum')->nullable();
            $table->foreignId('relatie_id')->nullable()->constrained('relaties')->nullOnDelete();
            $table->string('relatie_naam')->nullable();
            $table->string('contactpersoon_naam')->nullable();
            $table->string('onderwerp')->nullable();
            $table->string('klantreferentie')->nullable();
            $table->text('omschrijving')->nullable();
            $table->string('status', 20)->default('verzonden'); // concept | verzonden
            $table->bigInteger('excl_cent')->default(0);
            $table->bigInteger('incl_cent')->default(0);
            $table->bigInteger('open_cent')->default(0);
            $table->foreignId('opdracht_id')->nullable()->constrained('opdrachten')->nullOnDelete();
            $table->text('pdf_url')->nullable();
            $table->timestamps();
        });
        Schema::create('verkoopfactuurregels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('verkoopfactuur_id')->constrained('verkoopfacturen')->cascadeOnDelete();
            $table->unsignedInteger('volgorde');
            $table->boolean('is_groep')->default(false);
            $table->string('naam')->nullable();          // groepnaam of product
            $table->text('omschrijving')->nullable();
            $table->decimal('aantal', 14, 4)->default(0);
            $table->string('eenheid', 30)->nullable();
            $table->bigInteger('prijs_cent')->default(0);
            $table->decimal('korting_procent', 5, 2)->default(0);
            $table->decimal('btw_procent', 5, 2)->default(21);
            $table->string('grootboek', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verkoopfactuurregels');
        Schema::dropIfExists('verkoopfacturen');
    }
};
