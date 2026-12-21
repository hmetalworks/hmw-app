<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // In Gripp komt een klantnummer soms dubbel voor; de tweede krijgt dan (nog) geen nummer.
        Schema::table('relaties', function (Blueprint $table) {
            $table->unsignedInteger('klantnummer')->nullable()->change();
        });

        // Per onderdeel: tot wanneer is er gesynct, en wat gebeurde er de laatste keer.
        Schema::create('gripp_sync_status', function (Blueprint $table) {
            $table->id();
            $table->string('onderdeel', 30)->unique();
            $table->timestamp('vanaf')->nullable();      // volgende keer alles wat sindsdien veranderd is
            $table->timestamp('gelukt_op')->nullable();
            $table->unsignedInteger('nieuw')->default(0);
            $table->unsignedInteger('bijgewerkt')->default(0);
            $table->unsignedInteger('overgeslagen')->default(0);
            $table->text('melding')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gripp_sync_status');
    }
};
