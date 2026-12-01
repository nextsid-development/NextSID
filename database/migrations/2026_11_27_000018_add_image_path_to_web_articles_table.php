<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_articles', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('excerpt');
        });
    }

    public function down(): void
    {
        Schema::table('web_articles', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
