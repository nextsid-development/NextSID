<?php

namespace App\Services;

use App\Models\AttendanceHoliday;
use App\Models\AttendanceTrustedIp;
use App\Models\AttendanceWorkSchedule;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceAvailability
{
    private const GRACE_MINUTES = 10;

    public function statusFor(Request $request): array
    {
        if (! AttendanceTrustedIp::query()
            ->where('ip_address', $request->ip())
            ->where('is_active', true)
            ->exists()) {
            return ['available' => false, 'message' => 'Perangkat atau jaringan ini belum terdaftar untuk absensi.'];
        }

        $now = Carbon::now();
        $holiday = AttendanceHoliday::query()->whereDate('date', $now->toDateString())->first();
        if ($holiday !== null) {
            return ['available' => false, 'message' => $holiday->description.' Hari ini absensi tidak dibuka.'];
        }

        $schedule = AttendanceWorkSchedule::query()->where('weekday', $now->dayOfWeek)->first();
        if ($schedule === null || ! $schedule->is_workday || ! $schedule->start_time || ! $schedule->end_time) {
            return ['available' => false, 'message' => 'Hari ini bukan jadwal kerja perangkat desa.'];
        }

        $start = $now->copy()->setTimeFromTimeString($schedule->start_time)->subMinutes(self::GRACE_MINUTES);
        $end = $now->copy()->setTimeFromTimeString($schedule->end_time)->addMinutes(self::GRACE_MINUTES);
        if ($now->lt($start) || $now->gt($end)) {
            return [
                'available' => false,
                'message' => 'Jadwal kerja pukul '.$schedule->start_time.' sampai '.$schedule->end_time.'. Akses absensi dibuka 10 menit sebelum dan sesudah jadwal.',
            ];
        }

        return ['available' => true, 'message' => null];
    }
}
