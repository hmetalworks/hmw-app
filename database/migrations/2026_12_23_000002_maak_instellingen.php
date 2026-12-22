<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instellingen', function (Blueprint $table) {
            $table->id();
            $table->string('sleutel', 60)->unique();
            $table->string('waarde')->nullable();
            $table->timestamps();
        });

        $nu = now();
        DB::table('instellingen')->insert([
            ['sleutel' => 'kostprijs_per_uur_cent', 'waarde' => '5300', 'created_at' => $nu, 'updated_at' => $nu],
            ['sleutel' => 'meter_oranje_vanaf_cent', 'waarde' => '8000', 'created_at' => $nu, 'updated_at' => $nu],
            ['sleutel' => 'meter_groen_vanaf_cent', 'waarde' => '12000', 'created_at' => $nu, 'updated_at' => $nu],
            ['sleutel' => 'meter_donkergroen_vanaf_cent', 'waarde' => '15000', 'created_at' => $nu, 'updated_at' => $nu],
            ['sleutel' => 'meter_max_cent', 'waarde' => '20000', 'created_at' => $nu, 'updated_at' => $nu],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('instellingen');
    }
};
