<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bankrekeningen hebben in Gripp het IBAN als grootboeknummer (tot 34 tekens).
        Schema::table('grootboekrekeningen', function (Blueprint $table) {
            $table->string('nummer', 40)->change();
        });
    }

    public function down(): void
    {
        Schema::table('grootboekrekeningen', function (Blueprint $table) {
            $table->string('nummer', 10)->change();
        });
    }
};
