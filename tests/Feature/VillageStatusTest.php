<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageIdentity;
use App\Models\VillageStatusSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VillageStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'session.driver' => 'database',
            'session.connection' => 'sqlite',
            'cache.default' => 'array',
        ]);
        Cache::flush();
    }

    public function test_idm_page_displays_official_data_and_saves_selected_year(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        VillageIdentity::query()->create([
            'village_name' => 'Desa Contoh',
            'village_code' => '3201012001',
        ]);
        Http::fake([
            'idm.kemendesa.go.id/*' => Http::response([
                'mapData' => [
                    'SUMMARIES' => [
                        'SKOR_SAAT_INI' => 0.7123,
                        'STATUS' => 'BERKEMBANG',
                        'SKOR_MINIMAL' => 0.5987,
                        'TARGET_STATUS' => 'MAJU',
                    ],
                    'IDENTITAS' => [[
                        'nama_provinsi' => 'Jawa Barat',
                        'nama_kab_kota' => 'Kabupaten Contoh',
                        'nama_kecamatan' => 'Kecamatan Contoh',
                        'nama_desa' => 'Desa Contoh',
                    ]],
                    'ROW' => [[
                        'NO' => 1,
                        'INDIKATOR' => 'Akses layanan dasar',
                        'SKOR' => 0.7,
                        'KETERANGAN' => 'Tersedia',
                        'KEGIATAN' => 'Pemeliharaan',
                        'NILAI' => 0.1,
                        'PUSAT' => 'Ya',
                        'PROV' => 'Ya',
                        'KAB' => 'Ya',
                        'DESA' => 'Ya',
                        'CSR' => '',
                        'LAINNYA' => '',
                    ]],
                ],
            ]),
        ]);
        $this->loginAs($admin);

        $this->get('/admin/status-desa')
            ->assertOk()
            ->assertSee('Status IDM Desa')
            ->assertSee('0,7123')
            ->assertSee('Kabupaten Contoh')
            ->assertSee('Akses layanan dasar')
            ->assertSee('Status Desa');

        $this->put('/admin/status-desa/idm/tahun', ['year' => 2025])
            ->assertRedirect('/admin/status-desa?tab=idm');
        $this->assertSame(2025, VillageStatusSetting::query()->firstOrFail()->idm_year);
    }

    public function test_sdgs_page_shows_goal_scores_and_missing_codes_are_explained(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin);
        $this->get('/admin/status-desa?tab=sdgs')
            ->assertOk()
            ->assertSee('Kode BPS belum diisi')
            ->assertSee('Lengkapi identitas desa');

        VillageIdentity::query()->create([
            'village_name' => 'Desa Contoh',
            'bps_code' => '3201012001',
        ]);
        Http::fake([
            'sid.kemendesa.go.id/*' => Http::response([
                'average' => 72.5,
                'data' => [
                    ['score' => 81.2, 'image' => 'sdgs-1.png'],
                    ['score' => 63.8, 'image' => 'sdgs-2.png'],
                ],
            ]),
        ]);

        $this->get('/admin/status-desa?tab=sdgs')
            ->assertOk()
            ->assertSee('Status SDGs Desa')
            ->assertSee('72,50')
            ->assertSee('Tanpa Kemiskinan')
            ->assertSee('Tanpa Kelaparan');
    }

    public function test_failed_sdgs_refresh_preserves_cached_data(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        VillageIdentity::query()->create([
            'village_name' => 'Desa Contoh',
            'bps_code' => '3201012002',
        ]);
        Http::fake([
            'sid.kemendesa.go.id/*' => Http::response([
                'average' => 80,
                'data' => [['score' => 80, 'image' => 'sdgs-1.png']],
            ]),
        ]);
        $this->loginAs($admin);
        $this->get('/admin/status-desa?tab=sdgs')
            ->assertOk()
            ->assertSee('80,00');

        Http::fake([
            'sid.kemendesa.go.id/*' => Http::response([], 503),
        ]);
        $this->post('/admin/status-desa/sdgs/refresh')
            ->assertRedirect('/admin/status-desa?tab=sdgs');

        $this->get('/admin/status-desa?tab=sdgs')
            ->assertOk()
            ->assertSee('80,00');
        Http::assertSentCount(2);
    }

    public function test_operator_can_view_status_but_cannot_change_or_refresh_it(): void
    {
        $operator = User::factory()->create([
            'role' => 'operator',
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($operator);

        $this->get('/admin/status-desa')
            ->assertOk()
            ->assertSee('Status IDM Desa');
        $this->put('/admin/status-desa/idm/tahun', ['year' => now()->year])
            ->assertForbidden();
        $this->post('/admin/status-desa/idm/refresh')
            ->assertForbidden();
    }

    private function loginAs(User $admin): void
    {
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $admin->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === 'nextsid-desa-contoh-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}
