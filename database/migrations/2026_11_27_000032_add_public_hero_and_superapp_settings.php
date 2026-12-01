<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_site_settings', function (Blueprint $table): void {
            $table->string('hero_mode', 20)->default('slider')->after('articles_per_page');
            $table->string('hero_static_image_path')->nullable()->after('hero_mode');
            $table->boolean('hero_enabled')->default(true)->after('hero_static_image_path');
            $table->unsignedTinyInteger('quick_visible_count')->default(11)->after('hero_enabled');
            $table->json('quick_shortcuts')->nullable()->after('quick_visible_count');
        });

        DB::table('web_site_settings')->where('id', 1)->update([
            'quick_shortcuts' => json_encode([
                'profil-desa',
                'pemerintahan',
                'artikel',
                'galeri',
                'data-penduduk',
                'wilayah',
                'status-desa',
                'sdgs',
                'peta',
                'produk-hukum',
                'informasi-publik',
                'pengaduan',
                'lapak',
                'kehadiran',
                'inventaris',
                'pembangunan',
            ]),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('web_site_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'hero_mode',
                'hero_static_image_path',
                'hero_enabled',
                'quick_visible_count',
                'quick_shortcuts',
            ]);
        });
    }
};
