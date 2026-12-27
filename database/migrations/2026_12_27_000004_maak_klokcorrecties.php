<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stap 4a: geklokte tijd wijzigen. Elke wijziging bewaard: wie, wanneer, wat het was (spec 05). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klokcorrecties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('klokregel_id')->constrained('klokregels')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // wie wijzigde
            $table->dateTime('oud_start');
            $table->dateTime('oud_stop')->nullable();
            $table->dateTime('nieuw_start');
            $table->dateTime('nieuw_stop')->nullable();
            $table->string('reden', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klokcorrecties');
    }
};
