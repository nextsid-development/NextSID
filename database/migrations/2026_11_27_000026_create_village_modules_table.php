<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_modules', function (Blueprint $table): void {
            $table->string('key', 100)->primary();
            $table->string('name', 150);
            $table->string('group_name', 100);
            $table->boolean('is_available')->default(false);
            $table->boolean('is_enabled')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $catalog = [
            ['dashboard', 'Beranda', 'Sistem', true, true, 10],
            ['info-desa', 'Info Desa', 'Info Desa', true, true, 20],
            ['kependudukan', 'Kependudukan', 'Kependudukan', true, true, 30],
            ['pemerintahan-desa', 'Pemerintahan Desa', 'Info Desa', true, true, 31],
            ['wilayah-administratif', 'Wilayah Administratif', 'Info Desa', true, true, 32],
            ['status-desa', 'Status Desa', 'Info Desa', true, true, 33],
            ['calon-pemilih', 'Calon Pemilih', 'Kependudukan', true, true, 34],
            ['layanan-surat', 'Layanan Surat', 'Layanan Surat', true, true, 40],
            ['pemetaan', 'Pemetaan', 'Pemetaan', true, true, 50],
            ['buku-administrasi-desa', 'Buku Administrasi Desa', 'Buku Administrasi Desa', true, true, 60],
            ['admin-web', 'Admin Web', 'Admin Web', true, true, 70],
            ['pengaturan', 'Pengaturan', 'Pengaturan', true, true, 80],
            ['pengaduan', 'Pengaduan', 'Pengaduan', false, false, 90],
            ['keuangan', 'Keuangan', 'Keuangan', false, false, 100],
            ['kesehatan', 'Kesehatan', 'Kesehatan', false, false, 110],
            ['bantuan', 'Bantuan', 'Bantuan', false, false, 120],
            ['pertanahan', 'Pertanahan', 'Pertanahan', false, false, 130],
            ['analisis', 'Analisis', 'Analisis', false, false, 140],
            ['lapak', 'Lapak', 'Lapak', false, false, 150],
            ['sekretariat', 'Sekretariat', 'Sekretariat', false, false, 160],
            ['layanan-mandiri', 'Layanan Mandiri', 'Layanan Mandiri', false, false, 170],
            ['anjungan', 'Anjungan', 'Anjungan', false, false, 180],
            ['satu-data', 'Satu Data', 'Satu Data', false, false, 190],
            ['buku-tamu', 'Buku Tamu', 'Buku Tamu', false, false, 200],
        ];

        foreach ($catalog as [$key, $name, $group, $available, $enabled, $order]) {
            DB::table('village_modules')->insert([
                'key' => $key,
                'name' => $name,
                'group_name' => $group,
                'is_available' => $available,
                'is_enabled' => $enabled,
                'sort_order' => $order,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('village_modules');
    }
};
