<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 3.2: ook opdrachtbevestigingen bewaren zoals verstuurd (een verzending hoort bij een offerte óf een opdracht). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offerte_verzendingen', function (Blueprint $table) {
            $table->unsignedBigInteger('offerte_id')->nullable()->change();
            $table->foreignId('opdracht_id')->nullable()->after('offerte_id')->constrained('opdrachten')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('offerte_verzendingen', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opdracht_id');
        });
    }
};
