<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\WebWidget;
use App\Services\PublicWebpImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VillageGovernmentTest extends TestCase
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

    public function test_admin_can_manage_officials_and_publish_active_entries_on_the_village_portal(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/pemerintahan-desa')
            ->assertOk()
            ->assertSee('Pemerintah Desa')
            ->assertSee('Susunan pemerintahan');
        $this->assertDatabaseHas('village_modules', [
            'key' => 'pemerintahan-desa',
            'name' => 'Pemerintah Desa',
        ]);

        $this->post('/admin/pemerintahan-desa', [
            'person_source' => 'external',
            'position' => 'Kepala Desa',
            'name' => 'Siti Aminah',
            'nik' => '3201010101800001',
            'nip' => '198001012006042001',
            'phone' => '08123456789',
            'email' => 'kades@example.test',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect('/admin/pemerintahan-desa');

        $official = VillageOfficial::query()->firstOrFail();
        $this->assertDatabaseHas('village_officials', [
            'id' => $official->id,
            'position' => 'Kepala Desa',
            'nik' => '3201010101800001',
            'is_active' => true,
        ]);

        $this->get('/admin/pemerintahan-desa?search=3201010101800001')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('3201010101800001');

        $this->get('/')
            ->assertOk()
            ->assertSee('Aparatur Desa')
            ->assertSee('Siti Aminah')
            ->assertSee('Kepala Desa');

        $this->put('/admin/pemerintahan-desa/'.$official->id, [
            'person_source' => 'external',
            'position' => 'Kepala Desa',
            'name' => 'Siti Aminah',
            'nik' => '3201010101800001',
            'nip' => '198001012006042001',
            'phone' => '08123456789',
            'email' => 'kades@example.test',
            'sort_order' => 1,
            'is_active' => '0',
        ])->assertRedirect('/admin/pemerintahan-desa');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Siti Aminah');
    }

    public function test_invalid_official_email_is_rejected_without_creating_a_record(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->from('/admin/pemerintahan-desa/create')
            ->post('/admin/pemerintahan-desa', [
                'position' => 'Sekretaris Desa',
                'name' => 'Budi Santoso',
                'person_source' => 'external',
                'email' => 'not-an-email',
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/pemerintahan-desa/create');

        $this->assertDatabaseCount('village_officials', 0);
    }

    public function test_admin_can_upload_official_photo_and_configure_the_public_slider(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->post('/admin/pemerintahan-desa', [
            'person_source' => 'external',
            'position' => 'Kepala Desa',
            'name' => 'Siti Aminah',
            'sort_order' => 1,
            'is_active' => '1',
            'photo' => UploadedFile::fake()->image('siti.jpg'),
        ])->assertRedirect('/admin/pemerintahan-desa');

        $official = VillageOfficial::query()->firstOrFail();
        $this->assertNotNull($official->photo_path);
        Storage::disk('public')->assertExists($official->photo_path);
        $response = $this->get('/')
            ->assertOk()
            ->assertSee('Aparatur Desa')
            ->assertSee('data-official-previous', false)
            ->assertSee('data-official-play', false)
            ->assertSee('data-official-pause', false)
            ->assertSee('data-official-next', false);
        $response->assertSee(app(PublicWebpImages::class)->url($official->photo_path), false);

        $this->put('/admin/pemerintahan-desa/pengaturan-slider', [
            'autoplay' => '0',
            'interval_seconds' => 8,
        ])->assertRedirect('/admin/pemerintahan-desa');

        $settings = WebWidget::query()->where('widget_key', 'aparatur_desa')->firstOrFail()->settings;
        $this->assertFalse($settings['autoplay']);
        $this->assertSame(8, $settings['interval_seconds']);
    }

    public function test_admin_can_find_and_link_a_resident_by_nik_or_name_once(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $resident = Resident::create([
            'nik' => '3201010101800002',
            'name' => 'Dewi Lestari',
            'gender' => 'P',
            'status' => 'inactive',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/penduduk/cari?q=3201010101800002')
            ->assertOk()
            ->assertJsonPath('results.0.id', $resident->id)
            ->assertJsonPath('results.0.name', 'Dewi Lestari');
        $this->get('/admin/penduduk/cari?q=Dewi')
            ->assertOk()
            ->assertJsonPath('results.0.nik', '3201010101800002');

        $this->post('/admin/pemerintahan-desa', [
            'person_source' => 'resident',
            'resident_id' => $resident->id,
            'position' => 'Sekretaris Desa',
            'sort_order' => 2,
            'is_active' => '1',
        ])->assertRedirect('/admin/pemerintahan-desa');

        $official = VillageOfficial::query()->firstOrFail();
        $this->assertSame($resident->id, $official->resident_id);
        $this->assertSame($resident->nik, $official->nik);
        $this->assertSame($resident->name, $official->display_name);
        $this->get('/admin/pemerintahan-desa?search=Dewi')
            ->assertOk()
            ->assertSee('Dewi Lestari');
        $this->get('/admin/penduduk/cari?q=Dewi')
            ->assertOk()
            ->assertJsonCount(0, 'results');

        $this->from('/admin/pemerintahan-desa/create')
            ->post('/admin/pemerintahan-desa', [
                'person_source' => 'resident',
                'resident_id' => $resident->id,
                'position' => 'Bendahara',
                'sort_order' => 3,
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/pemerintahan-desa/create');

        $this->assertDatabaseCount('village_officials', 1);
    }

    public function test_resident_search_requires_admin_authentication(): void
    {
        $this->get('/admin/penduduk/cari?q=Rina')
            ->assertRedirect('/admin/login');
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
