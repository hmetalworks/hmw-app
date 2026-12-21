<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Kantoor logt in met e-mail; werkplaats en medewerkers met een gebruikersnaam.
            $table->string('email')->nullable()->change();
            $table->string('gebruikersnaam')->nullable()->unique()->after('name');
            $table->string('rol', 20)->default('medewerker')->after('gebruikersnaam');
            $table->boolean('actief')->default(true)->after('rol');

            // Tweestapsverificatie (alleen Kantoor). Geheim en herstelcodes worden versleuteld opgeslagen.
            $table->text('tweestaps_geheim')->nullable();
            $table->text('tweestaps_herstelcodes')->nullable();
            $table->timestamp('tweestaps_bevestigd_op')->nullable();
            $table->unsignedBigInteger('tweestaps_laatste_tijdstap')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['gebruikersnaam']);
            $table->dropColumn([
                'gebruikersnaam', 'rol', 'actief',
                'tweestaps_geheim', 'tweestaps_herstelcodes',
                'tweestaps_bevestigd_op', 'tweestaps_laatste_tijdstap',
            ]);
        });
    }
};
