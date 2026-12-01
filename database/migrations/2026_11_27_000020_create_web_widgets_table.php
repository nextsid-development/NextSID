<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_widgets', function (Blueprint $table) {
            $table->id();
            $table->string('widget_key', 60)->nullable()->unique();
            $table->string('title', 100);
            $table->string('widget_type', 20);
            $table->longText('content')->nullable();
            $table->string('image_path')->nullable();
            $table->json('settings')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index('sort_order');
        });

        $now = now();
        $widgets = [
            ['widget_key' => 'menu_kategori', 'title' => 'Menu Kategori', 'sort_order' => 2, 'is_active' => true],
            ['widget_key' => 'statistik', 'title' => 'Statistik', 'sort_order' => 4, 'is_active' => true],
            ['widget_key' => 'arsip_artikel', 'title' => 'Arsip Artikel', 'sort_order' => 5, 'is_active' => true],
            ['widget_key' => 'agenda', 'title' => 'Agenda', 'sort_order' => 6, 'is_active' => false],
            ['widget_key' => 'sinergi_program', 'title' => 'Sinergi Program', 'sort_order' => 7, 'is_active' => false],
            ['widget_key' => 'galeri', 'title' => 'Galeri', 'sort_order' => 8, 'is_active' => true],
            ['widget_key' => 'aparatur_desa', 'title' => 'Aparatur Desa', 'sort_order' => 9, 'is_active' => true],
            ['widget_key' => 'komentar', 'title' => 'Komentar', 'sort_order' => 10, 'is_active' => false],
            ['widget_key' => 'media_sosial', 'title' => 'Media Sosial', 'sort_order' => 11, 'is_active' => true],
            ['widget_key' => 'peta_wilayah_desa', 'title' => 'Peta Wilayah Desa', 'sort_order' => 12, 'is_active' => false],
            ['widget_key' => 'peta_lokasi_kantor', 'title' => 'Peta Lokasi Kantor', 'sort_order' => 13, 'is_active' => false],
            ['widget_key' => 'statistik_pengunjung', 'title' => 'Statistik Pengunjung', 'sort_order' => 14, 'is_active' => false],
            ['widget_key' => 'keuangan', 'title' => 'Keuangan', 'sort_order' => 15, 'is_active' => false],
        ];

        DB::table('web_widgets')->insert(array_map(
            fn (array $widget): array => [
                ...$widget,
                'widget_type' => 'system',
                'content' => null,
                'image_path' => null,
                'settings' => $widget['widget_key'] === 'aparatur_desa' ? json_encode(['show_overlay' => true]) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $widgets,
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('web_widgets');
    }
};
