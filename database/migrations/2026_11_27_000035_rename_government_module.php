<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('village_modules')
            ->where('key', 'pemerintahan-desa')
            ->update(['name' => 'Pemerintah Desa']);
    }

    public function down(): void
    {
        DB::table('village_modules')
            ->where('key', 'pemerintahan-desa')
            ->update(['name' => 'Pemerintahan Desa']);
    }
};
