<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 6d: iemand in de capaciteit mag (niet moet) aan een inlog gekoppeld zijn, voor Mijn week. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capaciteit_mensen', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('notitie')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('capaciteit_mensen', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
