<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceHoliday;
use App\Models\AttendanceRecord;
use App\Models\AttendanceTrustedIp;
use App\Models\AttendanceWorkSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceAdminController extends Controller
{
    private const WEEKDAYS = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public function index(Request $request): View
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $date = $data['date'] ?? today()->toDateString();
        $records = AttendanceRecord::query()
            ->whereDate('attendance_date', $date)
            ->orderBy('check_in_at')
            ->paginate(30)
            ->withQueryString();

        return view('admin.attendance.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'date' => $date,
            'records' => $records,
            'total' => AttendanceRecord::query()->whereDate('attendance_date', $date)->count(),
            'checkedOut' => AttendanceRecord::query()->whereDate('attendance_date', $date)->whereNotNull('check_out_at')->count(),
        ]);
    }

    public function settings(Request $request): View
    {
        return view('admin.attendance.settings', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'weekdays' => self::WEEKDAYS,
            'schedules' => AttendanceWorkSchedule::query()->get()->keyBy('weekday'),
            'holidays' => AttendanceHoliday::query()->orderByDesc('date')->paginate(10, ['*'], 'holidays_page'),
            'trustedIps' => AttendanceTrustedIp::query()->orderBy('ip_address')->get(),
            'currentIp' => $request->ip(),
        ]);
    }

    public function updateSchedules(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'schedules' => ['required', 'array', 'size:7'],
            'schedules.*.is_workday' => ['required', 'boolean'],
            'schedules.*.start_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.end_time' => ['nullable', 'date_format:H:i'],
        ]);

        DB::transaction(function () use ($data): void {
            foreach (self::WEEKDAYS as $weekday => $label) {
                $schedule = $data['schedules'][$weekday] ?? null;
                if ($schedule === null) {
                    throw ValidationException::withMessages(['schedules' => 'Lengkapi jadwal untuk setiap hari.']);
                }

                $isWorkday = (bool) $schedule['is_workday'];
                $start = $schedule['start_time'] ?? null;
                $end = $schedule['end_time'] ?? null;
                if ($isWorkday && (! $start || ! $end || $start >= $end)) {
                    throw ValidationException::withMessages([
                        "schedules.{$weekday}.end_time" => "Jam kerja {$label} harus memiliki rentang waktu yang benar.",
                    ]);
                }

                AttendanceWorkSchedule::query()->updateOrCreate(
                    ['weekday' => $weekday],
                    [
                        'start_time' => $isWorkday ? $start.':00' : null,
                        'end_time' => $isWorkday ? $end.':00' : null,
                        'is_workday' => $isWorkday,
                    ]
                );
            }
        });

        return back()->with('status', 'Jadwal kerja berhasil disimpan.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'unique:attendance_holidays,date'],
            'description' => ['required', 'string', 'max:180'],
        ]);
        AttendanceHoliday::query()->create($data);

        return redirect()
            ->to($request->attributes->get('admin_path').'/jam-kerja#hari-libur')
            ->with('status', 'Hari libur berhasil ditambahkan.');
    }

    public function destroyHoliday(Request $request, AttendanceHoliday $holiday): RedirectResponse
    {
        $holiday->delete();

        return redirect()
            ->to($request->attributes->get('admin_path').'/jam-kerja#hari-libur')
            ->with('status', 'Hari libur berhasil dihapus.');
    }

    public function storeTrustedIp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ip_address' => ['required', 'ip', 'max:45'],
            'label' => ['nullable', 'string', 'max:100'],
        ]);

        AttendanceTrustedIp::query()->updateOrCreate(
            ['ip_address' => $data['ip_address']],
            [
                'label' => $data['label'] ?? null,
                'is_active' => true,
                'created_by' => $request->user()?->id,
            ]
        );

        return back()->with('status', 'Jaringan tepercaya berhasil disimpan.');
    }

    public function destroyTrustedIp(AttendanceTrustedIp $device): RedirectResponse
    {
        $device->delete();

        return back()->with('status', 'Jaringan tepercaya berhasil dihapus.');
    }
}
