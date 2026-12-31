<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per groep: de losse regels op offerte, opdrachtbevestiging en factuur tonen (standaard uit, zoals "details verbergen" in Gripp). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offertegroepen', function (Blueprint $table) {
            $table->boolean('regels_tonen')->default(false)->after('is_optie');
        });
    }

    public function down(): void
    {
        Schema::table('offertegroepen', function (Blueprint $table) {
            $table->dropColumn('regels_tonen');
        });
    }
};
