<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 7a: factureren vanuit een opdracht; conceptfactuur in Informer (Informer geeft het nummer). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaties', function (Blueprint $table) {
            $table->unsignedBigInteger('informer_id')->nullable()->index();
            $table->boolean('btw_verlegd')->default(false);
        });
        Schema::table('verkoopfacturen', function (Blueprint $table) {
            $table->unsignedInteger('nummer')->nullable()->change();       // concept: nummer komt uit Informer
            $table->string('bron', 10)->default('gripp');                    // gripp | app
            $table->boolean('btw_verlegd')->default(false);
            $table->unsignedBigInteger('informer_id')->nullable()->unique();
            $table->string('gemaakt_door')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('verkoopfacturen', function (Blueprint $table) {
            $table->dropUnique(['informer_id']);
            $table->dropColumn(['bron', 'btw_verlegd', 'informer_id', 'gemaakt_door']);
        });
        Schema::table('relaties', function (Blueprint $table) {
            $table->dropIndex(['informer_id']);
            $table->dropColumn(['informer_id', 'btw_verlegd']);
        });
    }
};
