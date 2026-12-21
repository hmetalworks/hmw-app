<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bedragen in hele centen (8500 = € 85,00).
        Schema::create('producten', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('nummer')->unique();
            $table->string('naam');
            $table->text('omschrijving')->nullable();
            $table->foreignId('eenheid_id')->constrained('eenheden')->restrictOnDelete();
            $table->integer('verkoopprijs_cent')->default(0);
            $table->integer('inkoopprijs_cent')->default(0);
            $table->foreignId('btw_tarief_id')->constrained('btw_tarieven')->restrictOnDelete();
            $table->foreignId('grootboekrekening_id')->nullable()->constrained('grootboekrekeningen')->restrictOnDelete();
            $table->text('interne_notitie')->nullable();
            $table->boolean('gearchiveerd')->default(false);
            $table->unsignedInteger('gripp_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('pakketten', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('nummer')->unique();
            $table->string('naam');
            $table->text('omschrijving')->nullable();
            $table->text('interne_notitie')->nullable();
            $table->foreignId('eenheid_id')->nullable()->constrained('eenheden')->restrictOnDelete();
            $table->boolean('details_verbergen')->default(false);
            $table->boolean('gearchiveerd')->default(false);
            $table->unsignedInteger('gripp_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('pakketregels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pakket_id')->constrained('pakketten')->cascadeOnDelete();
            $table->unsignedSmallInteger('volgorde');
            $table->foreignId('product_id')->constrained('producten')->restrictOnDelete();
            $table->text('omschrijving')->nullable();
            $table->decimal('aantal', 10, 2)->default(0);
            $table->foreignId('eenheid_id')->constrained('eenheden')->restrictOnDelete();
            $table->integer('verkoopprijs_cent')->default(0);
            $table->integer('inkoopprijs_cent')->default(0);
            $table->decimal('korting_procent', 5, 2)->default(0);
            $table->unsignedInteger('gripp_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['pakket_id', 'volgorde']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pakketregels');
        Schema::dropIfExists('pakketten');
        Schema::dropIfExists('producten');
    }
};
