<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Uren die in Gripp op een opdracht zijn geschreven (alleen inzien; tellen mee bij Geklokt). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gripp_uren', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('gripp_id')->unique();
            $table->foreignId('opdracht_id')->constrained('opdrachten')->cascadeOnDelete();
            $table->date('datum')->nullable();
            $table->decimal('uren', 8, 3);
            $table->timestamps();
        });
        Schema::table('opdrachten', function (Blueprint $table) {
            // Wanneer de Gripp-uren van deze opdracht voor het eerst helemaal zijn opgehaald (daarna alleen wijzigingen).
            $table->timestamp('gripp_uren_op')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('opdrachten', fn (Blueprint $table) => $table->dropColumn('gripp_uren_op'));
        Schema::dropIfExists('gripp_uren');
    }
};
