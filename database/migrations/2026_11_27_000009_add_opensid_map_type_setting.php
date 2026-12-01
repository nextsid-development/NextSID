<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_map_settings', function (Blueprint $table) {
            $table->string('map_type', 1)->default('1');
        });

        DB::table('village_map_settings')
            ->where('provider', 'mapbox')
            ->update(['map_type' => '3']);
    }

    public function down(): void
    {
        Schema::table('village_map_settings', function (Blueprint $table) {
            $table->dropColumn('map_type');
        });
    }
};
