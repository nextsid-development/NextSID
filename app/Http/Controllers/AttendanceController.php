<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\User;
use App\Models\VillageModule;
use App\Services\AttendanceAvailability;
use App\Services\CaptchaChallenge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceAvailability $availability) {}

    public function index(Request $request, CaptchaChallenge $captcha): View
    {
        $this->ensureEnabled();
        $availability = $this->availability->statusFor($request);
        $user = $this->currentOfficial($request);

        if ($user === null) {
            return view('attendance.login', [
                'village' => $request->attributes->get('village'),
                'availability' => $availability,
                'attendancePath' => $this->attendancePath($request),
                'homePath' => $request->attributes->get('village_home_path'),
                'captcha' => $captcha->issue($request, 'attendance-login'),
            ]);
        }

        $record = AttendanceRecord::query()
            ->where('village_official_id', $user->village_official_id)
            ->whereDate('attendance_date', today())
            ->first();

        return view('attendance.index', [
            'village' => $request->attributes->get('village'),
            'user' => $user,
            'official' => $user->villageOfficial,
            'record' => $record,
            'availability' => $availability,
            'attendancePath' => $this->attendancePath($request),
        ]);
    }

    public function login(Request $request, CaptchaChallenge $captcha): RedirectResponse
    {
        $this->ensureEnabled();
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'captcha_token' => ['required', 'string', 'size:48'],
            'captcha_answer' => ['required', 'digits_between:1,2'],
        ]);

        $availability = $this->availability->statusFor($request);
        if (! $availability['available']) {
            throw ValidationException::withMessages(['username' => $availability['message']]);
        }
        $captcha->assertValid($request, 'attendance-login');

        $key = hash('sha256', Str::lower($data['username']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan masuk. Silakan coba kembali dalam satu menit.',
            ]);
        }

        $username = trim($data['username']);
        $user = User::query()
            ->where('is_active', true)
            ->whereHas('villageOfficial', fn ($query) => $query->where('is_active', true))
            ->where(function ($query) use ($username): void {
                $query->where('email', mb_strtolower($username))
                    ->orWhereHas('villageOfficial', function ($officialQuery) use ($username): void {
                        $officialQuery->where('email', mb_strtolower($username))
                            ->orWhere('nik', $username)
                            ->orWhere('nip', $username)
                            ->orWhereHas('resident', fn ($residentQuery) => $residentQuery->where('nik', $username));
                    });
            })
            ->with('villageOfficial.resident')
            ->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['username' => 'Akun perangkat desa atau kata sandi tidak sesuai.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('attendance_user_id', $user->id);

        return redirect()->to($this->attendancePath($request));
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $user = $this->currentOfficial($request);
        if ($user === null) {
            return redirect()->to($this->attendancePath($request));
        }

        $this->ensureAvailable($request);
        $existing = AttendanceRecord::query()
            ->where('village_official_id', $user->village_official_id)
            ->whereDate('attendance_date', today())
            ->first();

        if ($existing !== null) {
            throw ValidationException::withMessages(['attendance' => 'Absensi masuk hari ini sudah tercatat.']);
        }

        AttendanceRecord::query()->create([
            'village_official_id' => $user->village_official_id,
            'user_id' => $user->id,
            'official_name' => $user->villageOfficial->display_name,
            'official_position' => $user->villageOfficial->position,
            'attendance_date' => today(),
            'check_in_at' => now(),
            'check_in_ip' => $request->ip(),
        ]);

        return redirect()->to($this->attendancePath($request))->with('status', 'Absensi masuk berhasil dicatat.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $user = $this->currentOfficial($request);
        if ($user === null) {
            return redirect()->to($this->attendancePath($request));
        }

        $this->ensureAvailable($request);
        $data = $request->validate([
            'check_out_reason' => ['nullable', 'string', 'max:500'],
        ]);
        $record = AttendanceRecord::query()
            ->where('village_official_id', $user->village_official_id)
            ->whereDate('attendance_date', today())
            ->whereNull('check_out_at')
            ->first();

        if ($record === null) {
            throw ValidationException::withMessages(['attendance' => 'Belum ada absensi masuk yang dapat ditutup.']);
        }

        $record->update([
            'check_out_at' => now(),
            'check_out_ip' => $request->ip(),
            'check_out_reason' => $data['check_out_reason'] ?? null,
        ]);

        return redirect()->to($this->attendancePath($request))->with('status', 'Absensi pulang berhasil dicatat.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('attendance_user_id');
        $request->session()->regenerate();

        return redirect()->to($this->attendancePath($request));
    }

    private function currentOfficial(Request $request): ?User
    {
        $userId = $request->session()->get('attendance_user_id');
        if (! $userId) {
            return null;
        }

        $user = User::query()->with('villageOfficial.resident')->find($userId);
        if ($user === null || ! $user->is_active || $user->villageOfficial === null || ! $user->villageOfficial->is_active) {
            $request->session()->forget('attendance_user_id');

            return null;
        }

        return $user;
    }

    private function ensureAvailable(Request $request): void
    {
        $availability = $this->availability->statusFor($request);
        if (! $availability['available']) {
            throw ValidationException::withMessages(['attendance' => $availability['message']]);
        }
    }

    private function ensureEnabled(): void
    {
        $module = VillageModule::query()->find('kehadiran');
        abort_if($module !== null && (! $module->is_available || ! $module->is_enabled), 404);
    }

    private function attendancePath(Request $request): string
    {
        return rtrim((string) $request->attributes->get('village_home_path'), '/').'/kehadiran';
    }
}
