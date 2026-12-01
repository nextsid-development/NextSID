<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('village_modules')) {
            return;
        }

        if (! DB::table('village_modules')->where('key', 'kehadiran')->exists()) {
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

        foreach ([
            'kesehatan',
            'sekretariat',
            'keuangan',
            'analisis',
            'bantuan',
            'pertanahan',
            'lapak',
            'pengaduan',
            'layanan-mandiri',
            'anjungan',
            'satu-data',
            'buku-tamu',
        ] as $moduleKey) {
            DB::table('village_modules')
                ->where('key', $moduleKey)
                ->update([
                    'is_available' => true,
                    'is_enabled' => true,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('village_modules')) {
            return;
        }

        foreach ([
            'kesehatan',
            'sekretariat',
            'keuangan',
            'analisis',
            'bantuan',
            'pertanahan',
            'lapak',
            'pengaduan',
            'layanan-mandiri',
            'anjungan',
            'satu-data',
            'buku-tamu',
        ] as $moduleKey) {
            DB::table('village_modules')
                ->where('key', $moduleKey)
                ->update([
                    'is_available' => false,
                    'is_enabled' => false,
                    'updated_at' => now(),
                ]);
        }
    }
};
