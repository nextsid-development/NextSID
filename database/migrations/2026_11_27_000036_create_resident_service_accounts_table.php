<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_service_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('registration_open')->default(true);
            $table->timestamps();
        });

        DB::table('resident_service_settings')->insert([
            'id' => 1,
            'registration_open' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('resident_service_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resident_id')->unique()->constrained('residents')->cascadeOnDelete();
            $table->string('email')->unique();
            $table->string('telegram_id', 20)->unique();
            $table->string('pin');
            $table->string('status', 20)->default('pending')->index();
            $table->string('scan_ktp_path');
            $table->string('scan_kk_path');
            $table->string('selfie_path');
            $table->text('review_note')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_service_accounts');
        Schema::dropIfExists('resident_service_settings');
    }
};
