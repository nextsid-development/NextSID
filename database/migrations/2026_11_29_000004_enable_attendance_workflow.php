<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('village_modules')) {
            DB::table('village_modules')
                ->where('key', 'kehadiran')
                ->update([
                    'is_available' => true,
                    'is_enabled' => true,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('village_modules')) {
            DB::table('village_modules')
                ->where('key', 'kehadiran')
                ->update([
                    'is_available' => false,
                    'is_enabled' => false,
                    'updated_at' => now(),
                ]);
        }
    }
};
