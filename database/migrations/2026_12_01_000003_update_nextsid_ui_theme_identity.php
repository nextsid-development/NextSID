<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('village_themes')
            ->where('slug', 'nextsid-ui')
            ->update([
                'name' => 'NextSID UI',
                'version' => '1.0.0',
                'description' => 'Tema resmi NextSID yang responsif, mendukung PWA, dan menyediakan banner perayaan yang dapat dikonfigurasi.',
                'manifest' => json_encode([
                    'contract' => 'nextsid-ui/v1',
                    'author' => [
                        'name' => 'Saipul Bakri',
                        'url' => 'https://www.syah.my.id',
                    ],
                    'supports' => ['pwa', 'seo', 'dark-mode', 'mobile-super-app', 'event-banner'],
                ], JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('village_themes')
            ->where('slug', 'nextsid-ui')
            ->update([
                'name' => 'nextsid-ui',
                'version' => '1.0.0.0',
                'description' => 'Tema bawaan NextSID dengan Tabler modern, PWA, mode gelap, dan tata letak responsif desktop/mobile.',
                'manifest' => json_encode([
                    'contract' => 'nextsid-ui/v1',
                    'frontend' => 'safe-assets',
                    'supports' => ['pwa', 'seo', 'dark-mode', 'mobile-super-app'],
                ], JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
    }
};
