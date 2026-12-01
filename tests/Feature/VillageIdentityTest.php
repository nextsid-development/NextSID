<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageIdentity;
use App\Models\WebSocialLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VillageIdentityTest extends TestCase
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

    public function test_admin_can_update_identity_profile_and_public_tenant_branding(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/identitas-desa')
            ->assertOk()
            ->assertSee('Identitas Desa')
            ->assertSee('Desa Contoh');
        $this->get('/admin/identitas-desa/edit')
            ->assertOk()
            ->assertSee('Umum')
            ->assertSee('Profil')
            ->assertSee('Kode BPS');

        $this->put('/admin/identitas-desa', [
            'village_name' => 'Mekarjaya',
            'administrative_term' => 'Nagari',
            'subdivision_term' => 'Korong',
            'village_code' => '32.10.05.2001',
            'bps_code' => '3210052001',
            'postal_code' => '44172',
            'head_name' => 'Siti Aminah',
            'office_address' => 'Jalan Raya Desa Nomor 1',
            'email' => 'desa@example.test',
            'district_name' => 'Kecamatan Tengah',
            'regency_name' => 'Kabupaten Contoh',
            'province_name' => 'Jawa Barat',
            'ecology_land_type' => 'Sawah dan kebun',
            'internet_provider' => 'Fiber lokal',
            'village_status' => 'Bukan Adat',
            'logo' => UploadedFile::fake()->image('lambang.png'),
        ])->assertRedirect('/admin/identitas-desa');

        $identity = VillageIdentity::query()->firstOrFail();
        $this->assertSame($admin->id, $identity->updated_by);
        $this->assertSame('Mekarjaya', $identity->village_name);
        $this->assertSame('Nagari', $identity->administrative_term);
        $this->assertSame('Korong', $identity->subdivision_term);
        $this->assertSame('Sawah dan kebun', $identity->ecology_land_type);
        $this->assertNotNull($identity->logo_path);
        Storage::disk('public')->assertExists($identity->logo_path);

        $this->get('/')
            ->assertOk()
            ->assertSee('Nagari Mekarjaya')
            ->assertSee('Kecamatan Tengah')
            ->assertSee('/media/webp/', false);

        $this->get('/pwa/desa-contoh/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('name', 'Nagari Mekarjaya');
        $this->get('/admin/wilayah/create?type=dusun')
            ->assertOk()
            ->assertSee('<title>Tambah Korong · Nagari Mekarjaya</title>', false)
            ->assertSee('Korong adalah tingkat wilayah pertama.');
    }

    public function test_identity_form_rejects_invalid_postal_codes_without_saving(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->from('/admin/identitas-desa/edit')
            ->put('/admin/identitas-desa', [
                'village_name' => 'Desa Mekarjaya',
                'postal_code' => '123',
            ])
            ->assertRedirect('/admin/identitas-desa/edit');

        $this->assertDatabaseCount('village_identities', 0);
    }

    public function test_optional_social_links_can_be_saved_from_identity_and_rendered_in_the_footer(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/identitas-desa/edit')
            ->assertOk()
            ->assertSee('Media sosial')
            ->assertSee('name="social_urls[facebook]"', false)
            ->assertSee('name="social_urls[threads]"', false)
            ->assertSee('name="social_urls[linkedin]"', false);

        $this->put('/admin/identitas-desa', [
            'village_name' => 'Desa Contoh',
            'social_urls' => [
                'facebook' => 'https://facebook.com/desa.contoh',
                'x' => 'https://x.com/desa.contoh',
                'whatsapp' => 'https://wa.me/6281234567890',
                'threads' => 'https://threads.net/@desa.contoh',
            ],
        ])->assertRedirect('/admin/identitas-desa');

        $this->assertDatabaseHas('web_social_links', [
            'platform' => 'Facebook',
            'url' => 'https://facebook.com/desa.contoh',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('web_social_links', [
            'platform' => 'Threads',
            'url' => 'https://threads.net/@desa.contoh',
            'is_active' => true,
        ]);
        $this->assertDatabaseCount('web_social_links', 4);

        $this->put('/admin/identitas-desa', [
            'village_name' => 'Desa Contoh',
        ])->assertRedirect('/admin/identitas-desa');
        $this->assertTrue(WebSocialLink::query()->where('platform', 'Facebook')->firstOrFail()->is_active);

        $this->get('/')
            ->assertOk()
            ->assertSee('class="nextsid-footer-social"', false)
            ->assertSee('aria-label="Facebook"', false)
            ->assertSee('href="https://x.com/desa.contoh"', false)
            ->assertSee('aria-label="Threads"', false)
            ->assertDontSee('aria-label="LinkedIn"', false);

        $this->get('/admin/identitas-desa/edit')
            ->assertOk()
            ->assertSee('value="https://facebook.com/desa.contoh"', false)
            ->assertSee('value="https://threads.net/@desa.contoh"', false);

        $this->put('/admin/identitas-desa', [
            'village_name' => 'Desa Contoh',
            'social_urls' => [
                'facebook' => '',
                'whatsapp' => 'https://wa.me/6281234567890',
            ],
        ])->assertRedirect('/admin/identitas-desa');

        $facebook = WebSocialLink::query()->where('platform', 'Facebook')->firstOrFail();
        $this->assertFalse($facebook->fresh()->is_active);
        $this->assertDatabaseHas('web_social_links', [
            'platform' => 'WhatsApp',
            'is_active' => true,
        ]);
    }

    private function loginAs(string $email): void
    {
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === 'nextsid-desa-contoh-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}
