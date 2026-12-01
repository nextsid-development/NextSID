<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_officials', function (Blueprint $table) {
            $table->string('nik', 16)->nullable();
            $table->index('nik');
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->unique('resident_id');
        });
    }

    public function down(): void
    {
        Schema::table('village_officials', function (Blueprint $table) {
            $table->dropUnique(['resident_id']);
            $table->dropIndex(['nik']);
            $table->dropConstrainedForeignId('resident_id');
            $table->dropColumn('nik');
        });
    }
};
