<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 10)->index();
            $table->foreignId('parent_id')->nullable()->constrained('regions')->restrictOnDelete();
            $table->timestamps();

            $table->index(['type', 'parent_id']);
        });

        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->string('kk_number', 16)->unique();
            $table->text('address')->nullable();
            $table->foreignId('region_id')->nullable()->constrained('regions')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::table('residents', function (Blueprint $table) {
            $table->foreignId('family_id')->nullable()->constrained('families')->nullOnDelete();
            $table->string('family_relationship', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('family_id');
            $table->dropColumn('family_relationship');
        });

        Schema::dropIfExists('families');
        Schema::dropIfExists('regions');
    }
};
