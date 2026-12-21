<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Vast personeel of zzp'er (voor de planning). Leeg voor Kantoor.
            $table->string('soort', 10)->nullable()->after('actief');
            $table->string('notitie', 255)->nullable()->after('soort');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['soort', 'notitie']);
        });
    }
};
