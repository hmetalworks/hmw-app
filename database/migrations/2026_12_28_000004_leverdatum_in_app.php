<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Leverdatum in de app gewijzigd (Stefan, 27-12-2026): dan laat de Gripp-sync hem met rust. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('opdrachten', function (Blueprint $table) {
            $table->boolean('leverdatum_in_app')->default(false)->after('leverdatum');
        });
    }

    public function down(): void
    {
        Schema::table('opdrachten', function (Blueprint $table) {
            $table->dropColumn('leverdatum_in_app');
        });
    }
};
