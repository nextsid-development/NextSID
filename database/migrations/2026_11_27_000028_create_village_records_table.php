<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_records', function (Blueprint $table): void {
            $table->id();
            $table->string('record_type', 100)->index();
            $table->string('code', 100)->nullable()->index();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->date('record_date')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('population_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->string('action', 100);
            $table->string('description', 500);
            $table->string('performed_by', 150)->nullable();
            $table->json('changes')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('village_modules')) {
            foreach ([
                'kesehatan',
                'sekretariat',
                'keuangan',
                'analisis',
                'bantuan',
                'pertanahan',
                'lapak',
                'pengaduan',
                'layanan-mandiri',
                'anjungan',
                'satu-data',
                'buku-tamu',
            ] as $moduleKey) {
                DB::table('village_modules')
                    ->where('key', $moduleKey)
                    ->update([
                        'is_available' => true,
                        'is_enabled' => true,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('population_logs');
        Schema::dropIfExists('village_records');
    }
};
