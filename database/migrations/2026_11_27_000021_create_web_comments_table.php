<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('web_articles')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('web_comments')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 80);
            $table->string('author_email', 254)->nullable();
            $table->string('author_phone', 32)->nullable();
            $table->text('body');
            $table->string('status', 20)->default('pending')->index();
            $table->boolean('is_admin_reply')->default(false);
            $table->timestamps();
            $table->index(['article_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_comments');
    }
};
