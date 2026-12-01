<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('village_official_id')->nullable()->after('user_group_id')
                ->constrained('village_officials')->nullOnDelete();
            $table->foreignId('dusun_region_id')->nullable()->after('village_official_id')
                ->constrained('regions')->nullOnDelete();
        });

        $now = now();
        $groups = [
            [
                'name' => 'Preview',
                'slug' => 'preview',
                'description' => 'Hanya melihat dashboard dan konten Admin Web yang aman.',
                'sort_order' => 50,
                'permissions' => ['dashboard' => 1, 'admin-web' => 1],
            ],
            [
                'name' => 'Kepala Dusun',
                'slug' => 'kepala-dusun',
                'description' => 'Mengelola data penduduk yang berada di dusun tugasnya.',
                'sort_order' => 60,
                'permissions' => ['dashboard' => 1, 'kependudukan' => 7],
            ],
            [
                'name' => 'Keuangan',
                'slug' => 'keuangan',
                'description' => 'Melihat informasi dan laporan keuangan desa.',
                'sort_order' => 70,
                'permissions' => ['dashboard' => 1, 'keuangan' => 1],
            ],
        ];

        foreach ($groups as $group) {
            $id = DB::table('user_groups')->insertGetId([
                'name' => $group['name'],
                'slug' => $group['slug'],
                'description' => $group['description'],
                'is_system' => true,
                'is_active' => true,
                'sort_order' => $group['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($group['permissions'] as $moduleKey => $permissions) {
                DB::table('user_group_permissions')->insert([
                    'user_group_id' => $id,
                    'module_key' => $moduleKey,
                    'permissions' => $permissions,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('user_groups')->whereIn('slug', ['preview', 'kepala-dusun', 'keuangan'])->delete();

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('dusun_region_id');
            $table->dropConstrainedForeignId('village_official_id');
        });
    }
};
