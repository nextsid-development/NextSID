<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_status_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('idm_year')->default((int) now()->format('Y'));
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_status_settings');
    }
};
