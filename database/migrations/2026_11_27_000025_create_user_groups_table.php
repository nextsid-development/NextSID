<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('user_group_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_group_id')->constrained('user_groups')->cascadeOnDelete();
            $table->string('module_key', 100);
            $table->unsignedTinyInteger('permissions')->default(0);
            $table->timestamps();
            $table->unique(['user_group_id', 'module_key']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('user_group_id')->nullable()->after('role')->constrained('user_groups')->nullOnDelete();
        });

        $now = now();
        $groups = [
            ['name' => 'Administrator', 'slug' => 'administrator', 'description' => 'Akses penuh administrasi desa.', 'is_system' => true, 'sort_order' => 10],
            ['name' => 'Operator', 'slug' => 'operator', 'description' => 'Akses operasional desa.', 'is_system' => true, 'sort_order' => 20],
            ['name' => 'Redaksi', 'slug' => 'redaksi', 'description' => 'Mengelola konten Admin Web.', 'is_system' => true, 'sort_order' => 30],
            ['name' => 'Kontributor', 'slug' => 'kontributor', 'description' => 'Menambah dan mengelola konten terbatas.', 'is_system' => true, 'sort_order' => 40],
        ];

        foreach ($groups as $group) {
            $id = DB::table('user_groups')->insertGetId([
                ...$group,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $moduleKeys = match ($group['slug']) {
                'administrator' => ['dashboard', 'info-desa', 'kependudukan', 'statistik', 'kesehatan', 'layanan-surat', 'sekretariat', 'buku-administrasi-desa', 'keuangan', 'analisis', 'bantuan', 'pertanahan', 'pemetaan', 'pengaduan', 'admin-web', 'pengaturan', 'layanan-mandiri'],
                'operator' => ['dashboard', 'info-desa', 'kependudukan', 'kesehatan', 'layanan-surat', 'buku-administrasi-desa', 'pemetaan', 'admin-web', 'layanan-mandiri'],
                'redaksi' => ['dashboard', 'admin-web'],
                'kontributor' => ['dashboard', 'admin-web'],
            };

            foreach ($moduleKeys as $moduleKey) {
                DB::table('user_group_permissions')->insert([
                    'user_group_id' => $id,
                    'module_key' => $moduleKey,
                    'permissions' => match ($group['slug']) {
                        'administrator', 'operator', 'redaksi' => 7,
                        'kontributor' => 3,
                    },
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $administratorId = DB::table('user_groups')->where('slug', 'administrator')->value('id');
        $operatorId = DB::table('user_groups')->where('slug', 'operator')->value('id');

        DB::table('users')
            ->where(function ($query): void {
                $query->where('is_admin', true)->orWhere('role', 'administrator');
            })
            ->update(['user_group_id' => $administratorId]);

        DB::table('users')
            ->whereNull('user_group_id')
            ->update(['user_group_id' => $operatorId]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_group_id');
        });
        Schema::dropIfExists('user_group_permissions');
        Schema::dropIfExists('user_groups');
    }
};
