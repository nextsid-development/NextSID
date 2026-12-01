<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_gallery_albums', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamps();
            $table->index('sort_order');
        });

        Schema::create('web_gallery_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained('web_gallery_albums')->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('caption')->nullable();
            $table->string('source_type', 20);
            $table->string('image_path')->nullable();
            $table->string('image_url', 1000)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['album_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_gallery_images');
        Schema::dropIfExists('web_gallery_albums');
    }
};
