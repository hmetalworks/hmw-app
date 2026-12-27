<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stap 5b: Iwan of Stefan corrigeert. Weghalen = zacht verwijderen (oude waarde blijft bewaard, spec 05);
 * bij een correctie ook de opdracht vastleggen, en of het een wijziging, toevoeging of verwijdering was.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('klokregels', function (Blueprint $table) {
            $table->softDeletes();
        });
        Schema::table('klokcorrecties', function (Blueprint $table) {
            $table->string('soort', 12)->default('gewijzigd')->after('user_id'); // gewijzigd, toegevoegd, verwijderd
            $table->foreignId('oud_opdracht_id')->nullable()->after('nieuw_stop')->constrained('opdrachten')->nullOnDelete();
            $table->foreignId('nieuw_opdracht_id')->nullable()->after('oud_opdracht_id')->constrained('opdrachten')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('klokcorrecties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('nieuw_opdracht_id');
            $table->dropConstrainedForeignId('oud_opdracht_id');
            $table->dropColumn('soort');
        });
        Schema::table('klokregels', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
