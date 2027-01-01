<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Inkoopfacturen vanaf 2027 komen uit Informer (daar ingeboekt); het Gripp-archief blijft. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inkoopfacturen', function (Blueprint $table) {
            $table->unsignedBigInteger('gripp_id')->nullable()->change();
            $table->string('bron', 10)->default('gripp')->after('id');   // gripp | informer
            $table->unsignedBigInteger('informer_id')->nullable()->unique()->after('gripp_id');
            $table->text('informer_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inkoopfacturen', function (Blueprint $table) {
            $table->dropUnique(['informer_id']);
            $table->dropColumn(['bron', 'informer_id', 'informer_url']);
        });
    }
};
