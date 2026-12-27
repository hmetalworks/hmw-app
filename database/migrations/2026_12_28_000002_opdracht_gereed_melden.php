<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stap 5c: Gereed melden = afmelden van de klus (spec 04/05). Daarmee worden de geklokte uren goedgekeurd
 * en vastgelegd (besluit Stefan 27-12-2026: goedkeuren per opdracht bij afmelden, niet per dag).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('opdrachten', function (Blueprint $table) {
            $table->dateTime('gereed_op')->nullable()->after('omschrijving');
            $table->foreignId('gereed_door')->nullable()->after('gereed_op')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('opdrachten', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gereed_door');
            $table->dropColumn('gereed_op');
        });
    }
};
