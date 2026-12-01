<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_identities', function (Blueprint $table) {
            $table->decimal('office_latitude', 10, 7)->nullable();
            $table->decimal('office_longitude', 10, 7)->nullable();
            $table->json('boundary_geojson')->nullable();
            $table->string('boundary_fill_color', 7)->default('#e7f2ff');
            $table->string('boundary_border_color', 7)->default('#206bc4');
        });
    }

    public function down(): void
    {
        Schema::table('village_identities', function (Blueprint $table) {
            $table->dropColumn([
                'office_latitude',
                'office_longitude',
                'boundary_geojson',
                'boundary_fill_color',
                'boundary_border_color',
            ]);
        });
    }
};
