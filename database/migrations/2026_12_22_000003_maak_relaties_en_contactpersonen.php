<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Klanten, leveranciers en prospects; bedrijf of particulier.
        Schema::create('relaties', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('klantnummer')->unique();
            $table->string('soort', 12);              // bedrijf of particulier
            $table->boolean('is_klant')->default(false);
            $table->boolean('is_leverancier')->default(false);
            $table->boolean('is_prospect')->default(false);
            $table->string('naam');
            $table->string('statutaire_naam')->nullable();
            $table->string('aanhef', 12)->nullable(); // dhr, mevr, dhr_mevr
            $table->string('voornaam')->nullable();
            $table->string('tussenvoegsel', 20)->nullable();
            $table->string('achternaam')->nullable();

            // Eén adres.
            $table->string('straat')->nullable();
            $table->string('huisnummer', 20)->nullable();
            $table->string('postcode', 12)->nullable();
            $table->string('plaats')->nullable();
            $table->char('land', 2)->default('NL');

            // Apart factuuradres, alleen als dat nodig is.
            $table->boolean('factuuradres_apart')->default(false);
            $table->string('factuur_tav')->nullable();
            $table->string('factuur_straat')->nullable();
            $table->string('factuur_huisnummer', 20)->nullable();
            $table->string('factuur_postcode', 12)->nullable();
            $table->string('factuur_plaats')->nullable();
            $table->char('factuur_land', 2)->nullable();
            $table->string('factuur_via', 6)->default('email'); // post of email
            $table->string('factuur_email')->nullable();

            $table->string('kvk_nummer', 20)->nullable();
            $table->string('btw_nummer', 30)->nullable();
            $table->string('iban', 40)->nullable();
            $table->string('iban_tenaamstelling')->nullable();
            $table->string('bic', 15)->nullable();
            $table->string('telefoon', 30)->nullable();
            $table->string('mobiel', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->unsignedSmallInteger('betaaltermijn_dagen')->nullable();
            $table->unsignedSmallInteger('betaaltermijn_inkoop_dagen')->nullable();
            $table->text('notitie')->nullable();
            $table->boolean('actief')->default(true);
            $table->unsignedInteger('gripp_id')->nullable()->unique();
            $table->timestamps();

            $table->index('naam');
        });

        Schema::create('contactpersonen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('relatie_id')->constrained('relaties')->restrictOnDelete();
            $table->string('aanhef', 12)->nullable();
            $table->string('voornaam')->nullable();
            $table->string('tussenvoegsel', 20)->nullable();
            $table->string('achternaam')->nullable();
            $table->string('functie')->nullable();
            $table->string('afdeling')->nullable();
            $table->string('email')->nullable();
            $table->string('telefoon', 30)->nullable();
            $table->string('mobiel', 30)->nullable();
            $table->boolean('tonen_op_relatiekaart')->default(true);
            $table->boolean('actief')->default(true);
            $table->unsignedInteger('gripp_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contactpersonen');
        Schema::dropIfExists('relaties');
    }
};
