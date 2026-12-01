<?php

namespace Tests\Feature;

use App\Models\AttendanceHoliday;
use App\Models\AttendanceRecord;
use App\Models\AttendanceTrustedIp;
use App\Models\AttendanceWorkSchedule;
use App\Models\User;
use App\Models\VillageIdentity;
use App\Models\VillageModule;
use App\Models\VillageOfficial;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'session.driver' => 'database',
            'session.connection' => 'sqlite',
        ]);
        Carbon::setTestNow('2026-11-30 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_all_sign_in_pages_are_centered_and_use_the_village_logo(): void
    {
        Storage::fake('public');
        $logoPath = UploadedFile::fake()
            ->image('lambang-desa.png')
            ->storePublicly('village-identities/desa-contoh', 'public');
        VillageIdentity::query()->create([
            'village_name' => 'Desa Contoh',
            'logo_path' => $logoPath,
        ]);

        foreach (['/admin/login', '/layanan-mandiri/masuk', '/kehadiran'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('class="nextsid-auth-screen"', false)
                ->assertSee('/media/webp/', false)
                ->assertSee('Lambang Desa Contoh', false);
        }
    }

    public function test_linked_village_official_can_check_in_and_out_from_a_trusted_network(): void
    {
        $user = $this->createOfficialUser();
        $this->trustCurrentIp();

        $this->get('/kehadiran')
            ->assertOk()
            ->assertSee('Absensi Kehadiran')
            ->assertSee('Email atau NIK perangkat')
            ->assertSee('Verifikasi keamanan')
            ->assertSee('name="captcha_token"', false);

        $login = $this->postWithCaptcha('/kehadiran/masuk', [
            'username' => $user->villageOfficial->nik,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/kehadiran')
            ->assertSessionHas('attendance_user_id', $user->id);
        $this->useSessionCookie($login);
        $this->get('/kehadiran')->assertOk()->assertSee('Siti Aminah');

        $this->post('/kehadiran/check-in')->assertRedirect('/kehadiran');
        $this->assertDatabaseCount('attendance_records', 1);

        $record = AttendanceRecord::query()->firstOrFail();
        $this->assertSame($user->village_official_id, $record->village_official_id);
        $this->assertSame('09:00', $record->check_in_at->format('H:i'));

        $this->post('/kehadiran/check-out', ['check_out_reason' => 'Tugas selesai'])->assertRedirect('/kehadiran');

        $this->assertSame('Tugas selesai', $record->fresh()->check_out_reason);
        $this->assertSame('09:00', $record->fresh()->check_out_at->format('H:i'));
    }

    public function test_attendance_requires_a_trusted_ip_workday_and_open_schedule(): void
    {
        $this->createOfficialUser();
        $this->get('/kehadiran')
            ->assertOk()
            ->assertSee('jaringan ini belum terdaftar')
            ->assertDontSee('name="password"', false);

        $this->trustCurrentIp();
        AttendanceHoliday::query()->create([
            'date' => today()->toDateString(),
            'description' => 'Libur desa',
        ]);
        $this->get('/kehadiran')->assertOk()->assertSee('Libur desa');

        AttendanceHoliday::query()->delete();
        AttendanceWorkSchedule::query()->where('weekday', now()->dayOfWeek)->update(['is_workday' => false]);
        $this->get('/kehadiran')->assertOk()->assertSee('bukan jadwal kerja');
    }

    public function test_disabled_attendance_module_blocks_the_public_login(): void
    {
        VillageModule::query()->whereKey('kehadiran')->update(['is_enabled' => false]);

        $this->get('/kehadiran')->assertNotFound();
    }

    public function test_administrator_can_manage_work_schedules_holidays_and_trusted_networks(): void
    {
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $login = $this->postWithCaptcha('/admin/login', [
            'email' => $administrator->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $this->useSessionCookie($login);

        $settingsPage = $this->get('/admin/jam-kerja');
        $this->assertSame(200, $settingsPage->getStatusCode(), 'Admin settings redirected to '.$settingsPage->headers->get('Location'));
        $settingsPage->assertSee('Jadwal kerja mingguan');
        $schedules = [];
        for ($weekday = 0; $weekday <= 6; $weekday++) {
            $schedules[$weekday] = [
                'is_workday' => $weekday === 1 ? '1' : '0',
                'start_time' => $weekday === 1 ? '08:00' : '',
                'end_time' => $weekday === 1 ? '16:00' : '',
            ];
        }
        $this->put('/admin/jam-kerja', ['schedules' => $schedules])
            ->assertRedirect();
        $this->assertDatabaseHas('attendance_work_schedules', [
            'weekday' => 1,
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'is_workday' => true,
        ]);

        $this->post('/admin/jam-kerja/perangkat', [
            'ip_address' => '10.10.0.5',
            'label' => 'Kantor Desa',
        ])->assertRedirect();
        $this->assertDatabaseHas('attendance_trusted_ips', [
            'ip_address' => '10.10.0.5',
            'label' => 'Kantor Desa',
        ]);

        $this->post('/admin/hari-libur', [
            'date' => '2026-12-01',
            'description' => 'Hari libur khusus',
        ])->assertRedirect();
        $this->assertDatabaseHas('attendance_holidays', ['description' => 'Hari libur khusus']);
        $this->assertTrue(AttendanceHoliday::query()->whereDate('date', '2026-12-01')->exists());
    }

    private function createOfficialUser(): User
    {
        $official = VillageOfficial::query()->create([
            'position' => 'Sekretaris Desa',
            'name' => 'Siti Aminah',
            'nik' => '3200000000000011',
            'email' => 'siti.official@example.test',
            'is_active' => true,
        ]);

        return User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti.account@example.test',
            'password' => 'correct horse battery staple',
            'role' => 'operator',
            'is_admin' => false,
            'is_active' => true,
            'village_official_id' => $official->id,
        ]);
    }

    private function trustCurrentIp(): void
    {
        AttendanceTrustedIp::query()->create([
            'ip_address' => '127.0.0.1',
            'label' => 'Test client',
            'is_active' => true,
        ]);
    }

    private function useSessionCookie(TestResponse $response): void
    {
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'nextsid-desa-contoh-session');
        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}
