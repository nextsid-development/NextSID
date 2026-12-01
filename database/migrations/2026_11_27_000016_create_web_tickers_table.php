<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_tickers', function (Blueprint $table) {
            $table->id();
            $table->text('text');
            $table->string('link_type', 20)->default('none');
            $table->string('url', 500)->nullable();
            $table->foreignId('article_id')->nullable()->constrained('web_articles')->restrictOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_tickers');
    }
};
