<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_identities', function (Blueprint $table): void {
            $table->string('administrative_term', 50)->default('Desa')->after('village_name');
            $table->string('subdivision_term', 50)->default('Dusun')->after('administrative_term');
        });
    }

    public function down(): void
    {
        Schema::table('village_identities', function (Blueprint $table): void {
            $table->dropColumn(['administrative_term', 'subdivision_term']);
        });
    }
};
