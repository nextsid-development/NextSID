<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_map_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20)->default('osm');
            $table->longText('mapbox_token')->nullable();
            $table->longText('esri_api_key')->nullable();
            $table->decimal('center_latitude', 10, 7)->default(-6.2088);
            $table->decimal('center_longitude', 10, 7)->default(106.8456);
            $table->unsignedTinyInteger('zoom')->default(12);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('village_map_features', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->json('geometry');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_map_features');
        Schema::dropIfExists('village_map_settings');
    }
};
