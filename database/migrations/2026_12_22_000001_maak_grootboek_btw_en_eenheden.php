<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Grootboekrekeningen (alle rekeningen uit Gripp; boekhouding zelf blijft in Informer).
        Schema::create('grootboekrekeningen', function (Blueprint $table) {
            $table->id();
            $table->string('nummer', 10)->unique();
            $table->string('naam');
            $table->string('soort', 10);         // balans of resultaat
            $table->string('debet_credit', 6);   // debet of credit
            $table->string('categorie')->nullable();
            $table->boolean('actief')->default(true);
            $table->unsignedInteger('gripp_id')->nullable()->unique();
            $table->timestamps();
        });

        // Btw-tarieven. Percentage als geheel getal (21, 9, 0).
        Schema::create('btw_tarieven', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('naam', 50);
            $table->unsignedTinyInteger('percentage');
            $table->boolean('verlegd')->default(false);
            $table->boolean('actief')->default(true);
            $table->unsignedInteger('gripp_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('eenheden', function (Blueprint $table) {
            $table->id();
            $table->string('naam', 30)->unique();
            $table->unsignedInteger('gripp_id')->nullable()->unique();
            $table->timestamps();
        });

        // Vaste lijsten: horen bij de app, zijn geen klantdata.
        $nu = now();
        DB::table('btw_tarieven')->insert([
            ['code' => 'hoog', 'naam' => 'Btw 21%', 'percentage' => 21, 'verlegd' => false, 'gripp_id' => 27, 'created_at' => $nu, 'updated_at' => $nu],
            ['code' => 'laag', 'naam' => 'Btw 9%', 'percentage' => 9, 'verlegd' => false, 'gripp_id' => null, 'created_at' => $nu, 'updated_at' => $nu],
            ['code' => 'nul', 'naam' => 'Btw 0%', 'percentage' => 0, 'verlegd' => false, 'gripp_id' => 25, 'created_at' => $nu, 'updated_at' => $nu],
            ['code' => 'verlegd', 'naam' => 'Btw verlegd', 'percentage' => 0, 'verlegd' => true, 'gripp_id' => null, 'created_at' => $nu, 'updated_at' => $nu],
        ]);

        DB::table('eenheden')->insert(array_map(fn ($e) => $e + ['created_at' => $nu, 'updated_at' => $nu], [
            ['naam' => 'uur', 'gripp_id' => 1],
            ['naam' => 'stuks', 'gripp_id' => 3],
            ['naam' => 'prijs', 'gripp_id' => 4],
            ['naam' => 'm', 'gripp_id' => 212],
            ['naam' => 'sets', 'gripp_id' => 213],
            ['naam' => 'kilo', 'gripp_id' => 214],
            ['naam' => 'minuten', 'gripp_id' => 215],
        ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('eenheden');
        Schema::dropIfExists('btw_tarieven');
        Schema::dropIfExists('grootboekrekeningen');
    }
};
