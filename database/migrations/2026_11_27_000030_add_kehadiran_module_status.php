<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('village_modules') || DB::table('village_modules')->where('key', 'kehadiran')->exists()) {
            return;
        }

        DB::table('village_modules')->insert([
            'key' => 'kehadiran',
            'name' => 'Kehadiran',
            'group_name' => 'Kehadiran',
            'is_available' => false,
            'is_enabled' => false,
            'sort_order' => 165,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('village_modules')) {
            DB::table('village_modules')->where('key', 'kehadiran')->delete();
        }
    }
};
