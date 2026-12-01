<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('village_themes')
            ->where('slug', 'nextsid-ui')
            ->update([
                'version' => config('app.theme_version', '1.0.0.0'),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('village_themes')
            ->where('slug', 'nextsid-ui')
            ->update([
                'version' => '1.0.0',
                'updated_at' => now(),
            ]);
    }
};
