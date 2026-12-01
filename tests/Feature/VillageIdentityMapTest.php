<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use App\Models\VillageIdentity;
use App\Models\VillageMapSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageIdentityMapTest extends TestCase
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

    public function test_admin_can_save_office_location_and_draw_a_styled_village_boundary(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin);

        $this->get('/admin/identitas-desa')
            ->assertOk()
            ->assertSee('Lokasi Kantor Desa')
            ->assertSee('Peta Wilayah Desa');
        $this->get('/admin/identitas-desa/lokasi-kantor')->assertOk()->assertSee('Latitude');
        $this->get('/admin/identitas-desa/peta-wilayah')->assertOk()->assertSee('Warna area');

        $this->put('/admin/identitas-desa/lokasi-kantor', [
            'office_latitude' => '-7.1234567',
            'office_longitude' => '108.1234567',
            'zoom' => 16,
        ])->assertRedirect('/admin/identitas-desa/lokasi-kantor');

        $identity = VillageIdentity::query()->firstOrFail();
        $this->assertEquals(-7.1234567, $identity->office_latitude);
        $this->assertEquals(108.1234567, $identity->office_longitude);
        $this->assertEquals(-7.1234567, VillageMapSetting::query()->firstOrFail()->center_latitude);

        $boundary = [
            'type' => 'FeatureCollection',
            'features' => [[
                'type' => 'Feature',
                'properties' => [],
                'geometry' => [
                    'type' => 'Polygon',
                    'coordinates' => [[
                        [108.0, -7.0],
                        [108.1, -7.0],
                        [108.1, -7.1],
                        [108.0, -7.0],
                    ]],
                ],
            ]],
        ];

        $this->put('/admin/identitas-desa/peta-wilayah', [
            'boundary_geojson' => json_encode($boundary),
            'boundary_fill_color' => '#abcdef',
            'boundary_border_color' => '#123456',
        ])->assertRedirect('/admin/identitas-desa/peta-wilayah');

        $identity->refresh();
        $this->assertSame('#abcdef', $identity->boundary_fill_color);
        $this->assertSame('FeatureCollection', $identity->boundary_geojson['type']);
        $this->get('/admin/pemetaan/peta')->assertOk()->assertSee('108.1');

        $this->delete('/admin/identitas-desa/peta-wilayah')
            ->assertRedirect('/admin/identitas-desa/peta-wilayah');
        $this->assertNull($identity->fresh()->boundary_geojson);
    }

    public function test_homepage_renders_compact_local_conditions_from_village_identity_coordinates(): void
    {
        VillageIdentity::query()->create([
            'village_name' => 'Desa Contoh',
            'district_name' => 'Kecamatan Contoh',
            'regency_name' => 'Kabupaten Contoh',
            'office_latitude' => -7.1234567,
            'office_longitude' => 108.1234567,
        ]);
        Resident::query()->create([
            'nik' => '3201010101010001',
            'name' => 'Warga Contoh',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('stat-container statistikstyle denava-smart-stat', false)
            ->assertSee('nextsid-info-widgets', false)
            ->assertSee('Waktu Sholat')
            ->assertSee('Cuaca')
            ->assertSee('Kualitas Udara')
            ->assertSee('data-latitude="-7.1234567"', false)
            ->assertSee('data-longitude="108.1234567"', false)
            ->assertSee('Kecamatan Contoh')
            ->assertSee('Kabupaten Contoh');
    }

    public function test_invalid_village_boundary_is_not_saved(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin);

        $this->from('/admin/identitas-desa/peta-wilayah')
            ->put('/admin/identitas-desa/peta-wilayah', [
                'boundary_geojson' => json_encode([
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [108.0, -7.0],
                    ],
                    'properties' => [],
                ]),
                'boundary_fill_color' => '#abcdef',
                'boundary_border_color' => '#123456',
            ])
            ->assertRedirect('/admin/identitas-desa/peta-wilayah');

        $this->assertDatabaseCount('village_identities', 0);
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
