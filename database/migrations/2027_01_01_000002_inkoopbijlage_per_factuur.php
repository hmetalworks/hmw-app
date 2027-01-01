<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Eén bestand in Gripp kan aan meer inkoopfacturen hangen: uniek per factuur, niet over alles. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inkoopfactuurbijlagen', function (Blueprint $table) {
            $table->dropUnique(['gripp_id']);
            $table->index('gripp_id');
            $table->unique(['inkoopfactuur_id', 'gripp_id']);
        });
    }

    public function down(): void
    {
        Schema::table('inkoopfactuurbijlagen', function (Blueprint $table) {
            $table->dropUnique(['inkoopfactuur_id', 'gripp_id']);
            $table->dropIndex(['gripp_id']);
            $table->unique('gripp_id');
        });
    }
};
