<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_slider_settings', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20)->default('latest');
            $table->foreignId('album_id')->nullable()->constrained('web_gallery_albums')->nullOnDelete();
            $table->unsignedTinyInteger('image_count')->default(10);
            $table->timestamps();
        });

        DB::table('web_slider_settings')->insert([
            'id' => 1,
            'source' => 'latest',
            'album_id' => null,
            'image_count' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('web_slider_settings');
    }
};
