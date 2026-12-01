<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_themes', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->string('category', 20)->default('umum');
            $table->string('version', 30)->nullable();
            $table->string('description', 1000)->nullable();
            $table->string('path', 500)->nullable();
            $table->string('thumbnail_path', 500)->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(false);
            $table->json('options')->nullable();
            $table->json('manifest')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('village_themes')->insert([
            'name' => 'nextsid-ui',
            'slug' => 'nextsid-ui',
            'category' => 'umum',
            'version' => (string) config('app.theme_version', '1.0.0.0'),
            'description' => 'Tema bawaan NextSID dengan Tabler modern, PWA, mode gelap, dan tata letak responsif desktop/mobile.',
            'path' => null,
            'thumbnail_path' => null,
            'is_system' => true,
            'is_active' => true,
            'options' => json_encode([]),
            'manifest' => json_encode([
                'contract' => 'nextsid-ui/v1',
                'frontend' => 'safe-assets',
                'supports' => ['pwa', 'seo', 'dark-mode', 'mobile-super-app'],
            ]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('village_themes');
    }
};
