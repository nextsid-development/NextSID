<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->foreignId('parent_id')->nullable()->constrained('web_menu_items')->restrictOnDelete();
            $table->string('link_type', 20)->default('none');
            $table->string('url', 500)->nullable();
            $table->boolean('open_new_tab')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['parent_id', 'sort_order']);
        });

        $now = now();
        DB::table('web_menu_items')->insert([
            [
                'title' => 'Beranda',
                'link_type' => 'none',
                'url' => null,
                'sort_order' => 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'title' => 'Artikel',
                'link_type' => 'internal',
                'url' => 'artikel',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('web_menu_items');
    }
};
