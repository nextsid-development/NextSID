<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserGroup;
use App\Models\VillageTheme;
use App\Services\UpcomingIndonesianCelebration;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class AdminWebThemeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var list<string>
     */
    private array $themeArchives = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'session.driver' => 'database',
            'session.connection' => 'sqlite',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->themeArchives as $path) {
            File::delete($path);
        }

        parent::tearDown();
    }

    public function test_administrator_can_view_scan_activate_and_configure_themes(): void
    {
        Storage::fake('public');
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $this->loginAs($administrator->email);

        $this->get('/admin/admin-web/tema')
            ->assertOk()
            ->assertSee('Tema website desa')
            ->assertSee('nextsid-ui')
            ->assertSee('NextSID UI')
            ->assertSee('Versi v1.0.0')
            ->assertSee('Saipul Bakri')
            ->assertSee('https://www.syah.my.id');

        $this->post('/admin/admin-web/tema/pindai')
            ->assertRedirect();

        $nextsid = VillageTheme::query()->where('slug', 'nextsid-ui')->firstOrFail();
        $this->get('/admin/admin-web/tema/'.$nextsid->id.'/pengaturan')
            ->assertOk()
            ->assertSee('Pengaturan tema')
            ->assertSee('Aktifkan banner hari perayaan')
            ->assertSee('1920 × 600 piksel')
            ->assertSee('area tengah gambar')
            ->assertSee('type="file"', false);

        $this->put('/admin/admin-web/tema/'.$nextsid->id.'/pengaturan', [
            'options' => [
                'display_name' => 'NextSID Desa',
                'accent_color' => '#206bc4',
                'event_banner_enabled' => 0,
                'event_banner_image' => UploadedFile::fake()->image('perayaan.png'),
            ],
        ])
            ->assertRedirect('/admin/admin-web/tema/'.$nextsid->id.'/pengaturan');

        $options = $nextsid->fresh()->options;
        $this->assertFalse($options['event_banner_enabled']);
        $this->assertTrue(Storage::disk('public')->exists($options['event_banner_image_path']));

        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-event-countdown', false);

        $this->put('/admin/admin-web/tema/'.$nextsid->id.'/pengaturan', [
            'options' => [
                'event_banner_enabled' => 1,
            ],
        ])->assertRedirect('/admin/admin-web/tema/'.$nextsid->id.'/pengaturan');

        $this->assertTrue(Storage::disk('public')->exists($options['event_banner_image_path']));
        $event = app(UpcomingIndonesianCelebration::class)->next();
        $this->assertNotNull($event);
        $homepage = $this->get('/')
            ->assertOk()
            ->assertSee('data-event-countdown', false)
            ->assertSee($event['name'])
            ->getContent();
        $quickGridStart = strpos($homepage, '<section class="nextsid-superapp-grid"');
        $quickGridEnd = $quickGridStart === false ? false : strpos($homepage, '</section>', $quickGridStart);
        $bannerStart = strpos($homepage, '<section class="nextsid-event-banner"');
        $this->assertNotFalse($quickGridEnd);
        $this->assertNotFalse($bannerStart);
        $this->assertLessThan($bannerStart, $quickGridEnd);

        $this->assertDatabaseHas('village_themes', [
            'id' => $nextsid->id,
            'is_active' => true,
            'slug' => 'nextsid-ui',
        ]);
    }

    public function test_celebration_calendar_returns_the_next_fixed_date(): void
    {
        CarbonImmutable::setTestNow('2026-12-01 10:00:00');

        try {
            $event = app(UpcomingIndonesianCelebration::class)->next();
        } finally {
            CarbonImmutable::setTestNow();
        }

        $this->assertSame([
            'month' => 12,
            'day' => 22,
            'name' => 'Hari Ibu Nasional',
            'category' => 'Peringatan Nasional',
            'theme' => 'nasional',
            'date' => '2026-12-22',
        ], $event);
    }

    public function test_system_and_active_themes_cannot_be_deleted(): void
    {
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $this->loginAs($administrator->email);

        $nextsid = VillageTheme::query()->where('slug', 'nextsid-ui')->firstOrFail();

        $this->from('/admin/admin-web/tema')
            ->delete('/admin/admin-web/tema/'.$nextsid->id)
            ->assertRedirect();
        $this->assertDatabaseHas('village_themes', ['id' => $nextsid->id]);
    }

    public function test_operator_cannot_manage_themes(): void
    {
        UserGroup::query()->where('slug', 'operator')->firstOrFail()
            ->permissions()->updateOrCreate(['module_key' => 'admin-web'], ['permissions' => 0]);
        $operator = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'Operator#2026!Secure',
            'role' => 'operator',
            'is_admin' => false,
            'is_active' => true,
        ]);
        $this->loginAs($operator->email, 'Operator#2026!Secure');

        $this->get('/admin/admin-web/tema')->assertForbidden();
    }

    public function test_operator_with_admin_web_permission_can_configure_nextsid_ui_banner(): void
    {
        $operatorGroup = UserGroup::query()->where('slug', 'operator')->firstOrFail();
        $operatorGroup->permissions()->updateOrCreate(
            ['module_key' => 'admin-web'],
            ['permissions' => 5],
        );
        $operator = User::factory()->create([
            'email' => 'web-operator@example.test',
            'password' => 'Operator#2026!Secure',
            'role' => 'operator',
            'is_admin' => false,
            'is_active' => true,
        ]);
        $this->loginAs($operator->email, 'Operator#2026!Secure');

        $this->get('/admin/admin-web/tema')
            ->assertOk()
            ->assertSee('Pengaturan')
            ->assertSee('href="/admin/admin-web/tema"', false)
            ->assertDontSee('Unggah tema');

        $theme = VillageTheme::query()->where('slug', 'nextsid-ui')->firstOrFail();
        $this->put('/admin/admin-web/tema/'.$theme->id.'/pengaturan', [
            'options' => ['event_banner_enabled' => 0],
        ])->assertRedirect('/admin/admin-web/tema/'.$theme->id.'/pengaturan');

        $this->assertFalse($theme->fresh()->options['event_banner_enabled']);
        $this->post('/admin/admin-web/tema/pindai')->assertForbidden();
    }

    public function test_theme_scan_is_scoped_to_the_current_village_directory(): void
    {
        Storage::fake('public');
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $this->loginAs($administrator->email);

        foreach (['desa-contoh', 'desa-kedua'] as $village) {
            $base = "villages/{$village}/themes/sample-theme";
            Storage::disk('public')->put($base.'/theme.json', json_encode([
                'contract' => 'nextsid-theme/v1',
                'engine' => 'safe-assets',
                'name' => 'Sample Theme',
                'slug' => 'sample-theme',
                'assets' => ['css' => 'theme.css'],
            ], JSON_THROW_ON_ERROR));
            Storage::disk('public')->put($base.'/theme.css', '.sample { color: #000; }');
        }

        $this->post('/admin/admin-web/tema/pindai')->assertRedirect();

        $this->assertDatabaseHas('village_themes', [
            'slug' => 'sample-theme',
            'path' => 'villages/desa-contoh/themes/sample-theme',
        ]);
        $this->assertDatabaseMissing('village_themes', [
            'slug' => 'sample-theme',
            'path' => 'villages/desa-kedua/themes/sample-theme',
        ]);
    }

    public function test_theme_upload_replaces_existing_files_only_after_validated_extraction(): void
    {
        Storage::fake('public');
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $this->loginAs($administrator->email);

        $themePath = 'villages/desa-contoh/themes/sample-theme';
        Storage::disk('public')->put($themePath.'/old.css', '.old { color: red; }');

        $this->post('/admin/admin-web/tema/unggah', [
            'theme' => $this->themeArchive([
                'sample-theme/theme.json' => json_encode([
                    'contract' => 'nextsid-theme/v1',
                    'engine' => 'safe-assets',
                    'name' => 'Sample Theme',
                    'slug' => 'sample-theme',
                    'assets' => ['css' => 'theme.css'],
                ], JSON_THROW_ON_ERROR),
                'sample-theme/theme.css' => '.sample { color: blue; }',
            ]),
        ])->assertRedirect('/admin/admin-web/tema');

        $this->assertTrue(Storage::disk('public')->exists($themePath.'/theme.json'));
        $this->assertTrue(Storage::disk('public')->exists($themePath.'/theme.css'));
        $this->assertFalse(Storage::disk('public')->exists($themePath.'/old.css'));
    }

    public function test_oversized_theme_entry_is_rejected_without_changing_the_existing_theme(): void
    {
        Storage::fake('public');
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $this->loginAs($administrator->email);

        $themePath = 'villages/desa-contoh/themes/sample-theme';
        Storage::disk('public')->put($themePath.'/old.css', '.old { color: red; }');

        $this->from('/admin/admin-web/tema/unggah')
            ->post('/admin/admin-web/tema/unggah', [
                'theme' => $this->themeArchive([
                    'sample-theme/theme.json' => json_encode([
                        'contract' => 'nextsid-theme/v1',
                        'engine' => 'safe-assets',
                        'name' => 'Sample Theme',
                        'slug' => 'sample-theme',
                        'assets' => ['css' => 'theme.css'],
                    ], JSON_THROW_ON_ERROR),
                    'sample-theme/theme.css' => str_repeat('a', 10485761),
                ]),
            ])
            ->assertRedirect('/admin/admin-web/tema/unggah');

        $this->assertTrue(Storage::disk('public')->exists($themePath.'/old.css'));
        $this->assertFalse(Storage::disk('public')->exists($themePath.'/theme.json'));
        $this->assertSame([], Storage::disk('public')->allDirectories($themePath));
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function themeArchive(array $entries): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'nextsid-theme-');
        $this->assertNotFalse($path);
        $path = (string) $path;
        $this->themeArchives[] = $path;

        $zip = new ZipArchive;
        $this->assertSame(true, $zip->open($path, ZipArchive::OVERWRITE));

        foreach ($entries as $name => $contents) {
            $this->assertTrue($zip->addFromString($name, $contents));
        }

        $this->assertTrue($zip->close());

        return new UploadedFile($path, 'sample-theme.zip', 'application/zip', null, true);
    }

    private function loginAs(string $email, string $password = 'correct horse battery staple'): void
    {
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $email,
            'password' => $password,
        ])->assertRedirect('/admin');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'nextsid-desa-contoh-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}
