<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageIdentity;
use App\Models\VillageMapFeature;
use App\Models\VillageMapSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VillageMapTest extends TestCase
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
    }

    public function test_map_configuration_is_saved_encrypted_and_map_is_available(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin);

        $this->put('/admin/pemetaan/pengaturan', [
            'map_type' => '5',
            'mapbox_token' => 'pk.mapbox-test-token',
        ])->assertRedirect('/admin/pemetaan/pengaturan');

        $storedToken = DB::table('village_map_settings')->value('mapbox_token');
        $this->assertNotSame('pk.mapbox-test-token', $storedToken);
        $settings = VillageMapSetting::query()->firstOrFail();
        $this->assertSame('pk.mapbox-test-token', $settings->mapbox_token);
        $this->assertSame('5', $settings->map_type);

        $this->get('/admin/pemetaan/pengaturan')
            ->assertOk()
            ->assertDontSee('pk.mapbox-test-token')
            ->assertSee('Mapbox Streets')
            ->assertSee('Mapbox Satellite')
            ->assertSee('Mapbox Satellite-Street');
        $this->get('/admin/pemetaan/peta')
            ->assertOk()
            ->assertSee('pk.mapbox-test-token');

        VillageIdentity::query()->create([
            'village_name' => 'Contoh',
            'office_latitude' => -6.9924,
            'office_longitude' => 108.5097,
        ]);
        $homepage = $this->get('/');
        $homepage->assertOk()
            ->assertSee('pk.mapbox-test-token');
        preg_match_all(
            '/class="nextsid-map nextsid-footer-map"\s+data-map-config="([^"]*)"/',
            $homepage->getContent(),
            $mapConfigMatches,
        );
        $this->assertCount(2, $mapConfigMatches[1]);
        foreach ($mapConfigMatches[1] as $encodedConfig) {
            $mapConfig = json_decode(html_entity_decode($encodedConfig, ENT_QUOTES), true);
            $this->assertSame('5', $mapConfig['mapType']);
            $this->assertSame('pk.mapbox-test-token', $mapConfig['mapboxToken']);
        }

        $this->from('/admin/pemetaan/pengaturan')
            ->put('/admin/pemetaan/pengaturan', [
                'map_type' => '3',
                'remove_mapbox_token' => '1',
            ])->assertRedirect('/admin/pemetaan/pengaturan');

        $this->assertSame('pk.mapbox-test-token', VillageMapSetting::query()->firstOrFail()->mapbox_token);
    }

    public function test_openstreetmap_type_does_not_require_a_mapbox_token(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin);

        $this->put('/admin/pemetaan/pengaturan', [
            'map_type' => '2',
        ])->assertRedirect('/admin/pemetaan/pengaturan');

        $this->assertSame('2', VillageMapSetting::query()->firstOrFail()->map_type);
        $this->assertNull(VillageMapSetting::query()->firstOrFail()->mapbox_token);
    }

    public function test_mapbox_settings_warn_when_the_selected_map_has_no_saved_token(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        VillageMapSetting::query()->create([
            'map_type' => '5',
            'center_latitude' => -6.9924,
            'center_longitude' => 108.5097,
            'zoom' => 14,
        ]);
        $this->loginAs($admin);

        $this->get('/admin/pemetaan/pengaturan')
            ->assertOk()
            ->assertSee('Jenis peta saat ini menggunakan Mapbox, tetapi token belum tersimpan.');
    }

    public function test_public_footer_uses_the_identity_map_location_and_boundary(): void
    {
        VillageIdentity::query()->create([
            'village_name' => 'Contoh',
            'office_latitude' => -6.9924,
            'office_longitude' => 108.5097,
            'boundary_geojson' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [108.50, -6.99],
                    [108.51, -6.99],
                    [108.51, -6.98],
                    [108.50, -6.98],
                    [108.50, -6.99],
                ]],
            ],
        ]);
        VillageMapSetting::query()->create([
            'provider' => 'osm',
            'map_type' => '2',
            'center_latitude' => -6.9924,
            'center_longitude' => 108.5097,
            'zoom' => 14,
        ]);

        $response = $this->get('/');
        $response->assertOk()
            ->assertDontSee('class="limit-footer"', false)
            ->assertSee('Lokasi Kantor Desa')
            ->assertSee('Wilayah Desa')
            ->assertSee('data-map-office=', false)
            ->assertSee('data-map-boundary=', false)
            ->assertSee('data-map-fit-boundary="true"', false);

        $html = $response->getContent();
        $this->assertSame(2, substr_count($html, 'nextsid-map nextsid-footer-map'));
        $this->assertLessThan(
            strpos($html, '<div class="nextsid-footer-map-grid">'),
            strpos($html, '<footer class="footer footer-transparent d-print-none">'),
        );
    }

    public function test_spatial_submenus_store_valid_geometries_and_reject_wrong_geometry_types(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin);

        $this->post('/admin/pemetaan/titik', [
            'name' => 'Balai Desa',
            'description' => 'Kantor pemerintahan desa',
            'geometry' => json_encode([
                'type' => 'Point',
                'coordinates' => [108.123, -7.234],
            ]),
        ])->assertRedirect('/admin/pemetaan/titik');

        $feature = VillageMapFeature::query()->firstOrFail();
        $this->assertSame('titik', $feature->type);
        $this->assertSame('Point', $feature->geometry['type']);

        $this->from('/admin/pemetaan/garis/create')
            ->post('/admin/pemetaan/garis', [
                'name' => 'Garis tidak valid',
                'geometry' => json_encode([
                    'type' => 'Point',
                    'coordinates' => [108.123, -7.234],
                ]),
            ])
            ->assertRedirect('/admin/pemetaan/garis/create');

        $this->assertDatabaseCount('village_map_features', 1);

        $this->get('/admin/pemetaan/peta')
            ->assertOk()
            ->assertSee('Balai Desa');
    }

    public function test_admin_navigation_removes_unavailable_services_and_links_map_submenus(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Pemetaan')
            ->assertSee('Pengaturan peta')
            ->assertSee('Peta')
            ->assertSee('Poligon')
            ->assertSeeInOrder([
                'Administrasi Umum',
                'Administrasi Penduduk',
                'Administrasi Pembangunan',
                'Arsip Desa',
                'Buku Ekspedisi',
                'Buku Lembaran dan Berita Desa',
                'Buku Tanah Kas Desa',
                'Buku Tanah di Desa',
                'Buku Inventaris dan Kekayaan Desa',
                'Buku Mutasi Penduduk',
                'Buku Rekapitulasi Jumlah Penduduk',
                'Buku Penduduk Sementara',
                'Buku KTP dan KK',
                'Buku Rencana Kerja Pembangunan',
                'Bumindes Kegiatan Pembangunan',
                'Kader Pemberdayaan Masyarakat',
                'Buku Inventaris Hasil - Hasil Pembangunan',
            ])
            ->assertDontSee('Layanan pelanggan')
            ->assertDontSee('Pendaftaran kerja sama')
            ->assertDontSee('OpenDK');

        $this->get('/admin/pemetaan/titik')
            ->assertOk()
            ->assertSee('class="nav-link ps-4 active" href="/admin/pemetaan/titik"', false);
    }

    public function test_operator_can_use_map_features_but_cannot_manage_provider_keys(): void
    {
        $operator = User::factory()->create([
            'role' => 'operator',
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($operator);

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('Pengaturan peta');
        $this->get('/admin/pemetaan/peta')->assertOk();
        $this->get('/admin/pemetaan/pengaturan')->assertForbidden();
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
