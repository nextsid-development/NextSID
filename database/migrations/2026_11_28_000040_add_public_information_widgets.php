<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('web_widgets')) {
            return;
        }

        $now = now();
        foreach (
            [
                ['widget_key' => 'waktu_shalat', 'title' => 'Waktu Shalat', 'sort_order' => 16, 'is_active' => true],
                ['widget_key' => 'cuaca', 'title' => 'Cuaca Desa', 'sort_order' => 17, 'is_active' => true],
                ['widget_key' => 'agenda', 'title' => 'Agenda Desa', 'sort_order' => 18, 'is_active' => false],
                ['widget_key' => 'peta_wilayah_desa', 'title' => 'Peta Wilayah Desa', 'sort_order' => 19, 'is_active' => true],
                ['widget_key' => 'peta_lokasi_kantor', 'title' => 'Peta Lokasi Kantor', 'sort_order' => 20, 'is_active' => true],
                ['widget_key' => 'keuangan', 'title' => 'Transparansi Keuangan', 'sort_order' => 21, 'is_active' => false],
            ] as $widget
        ) {
            if (DB::table('web_widgets')->where('widget_key', $widget['widget_key'])->exists()) {
                continue;
            }

            DB::table('web_widgets')->insert([
                ...$widget,
                'widget_type' => 'system',
                'content' => null,
                'image_path' => null,
                'settings' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('web_widgets')) {
            return;
        }

        DB::table('web_widgets')
            ->whereIn('widget_key', [
                'waktu_shalat',
                'cuaca',
                'agenda',
                'peta_wilayah_desa',
                'peta_lokasi_kantor',
                'keuangan',
            ])
            ->delete();
    }
};
