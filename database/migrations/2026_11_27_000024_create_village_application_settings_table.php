<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_application_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('public_site_enabled')->default(true);
            $table->text('maintenance_message')->nullable();
            $table->timestamps();
        });

        DB::table('village_application_settings')->insert([
            'id' => 1,
            'public_site_enabled' => true,
            'maintenance_message' => 'Website desa sedang dalam pemeliharaan. Silakan kembali beberapa saat lagi.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('village_application_settings');
    }
};
