<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Montage op een vaste dag (Stefan, 27-12-2026): datum en eventueel tijd. Hoort bij de app, ook bij opdrachten uit Gripp. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('opdrachten', function (Blueprint $table) {
            $table->date('montage_datum')->nullable()->after('leverdatum_in_app');
            $table->string('montage_tijd', 5)->nullable()->after('montage_datum'); // HH:MM
        });
    }

    public function down(): void
    {
        Schema::table('opdrachten', function (Blueprint $table) {
            $table->dropColumn(['montage_datum', 'montage_tijd']);
        });
    }
};
