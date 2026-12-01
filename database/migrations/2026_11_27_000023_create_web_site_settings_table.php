<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_site_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('articles_per_page')->default(8);
            $table->timestamps();
        });

        DB::table('web_site_settings')->insert([
            'id' => 1,
            'articles_per_page' => 8,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('web_site_settings');
    }
};
