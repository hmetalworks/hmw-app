<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Wat er verwijderd is, door wie en wanneer. Regels ouder dan 60 dagen gaan vanzelf weg.
        Schema::create('logboek', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('gebruiker');
            $table->string('actie', 40);
            $table->string('omschrijving', 500);
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logboek');
    }
};
