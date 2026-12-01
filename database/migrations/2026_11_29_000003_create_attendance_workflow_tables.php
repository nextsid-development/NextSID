<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_work_schedules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('weekday')->unique();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('is_workday')->default(true);
            $table->timestamps();
        });

        Schema::create('attendance_holidays', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->unique();
            $table->string('description', 180);
            $table->timestamps();
        });

        Schema::create('attendance_trusted_ips', function (Blueprint $table): void {
            $table->id();
            $table->string('ip_address', 45)->unique();
            $table->string('label', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('village_official_id')->nullable()->constrained('village_officials')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('official_name', 150);
            $table->string('official_position', 100);
            $table->date('attendance_date');
            $table->dateTime('check_in_at');
            $table->string('check_in_ip', 45);
            $table->dateTime('check_out_at')->nullable();
            $table->string('check_out_ip', 45)->nullable();
            $table->string('check_out_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['village_official_id', 'attendance_date']);
            $table->index(['attendance_date', 'check_in_at']);
        });

        $now = now();
        $schedules = [];
        for ($weekday = 0; $weekday <= 6; $weekday++) {
            $isWorkday = $weekday >= 1 && $weekday <= 5;
            $schedules[] = [
                'weekday' => $weekday,
                'start_time' => $isWorkday ? '08:00:00' : null,
                'end_time' => $isWorkday ? '16:00:00' : null,
                'is_workday' => $isWorkday,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('attendance_work_schedules')->insert($schedules);
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_trusted_ips');
        Schema::dropIfExists('attendance_holidays');
        Schema::dropIfExists('attendance_work_schedules');
    }
};
