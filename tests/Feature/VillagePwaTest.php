<?php

namespace Tests\Feature;

use App\Models\VillageIdentity;
use App\Models\VillageTheme;
use App\Models\WebArticle;
use App\Models\WebCategory;
use App\Support\VillageRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VillagePwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
    }

    public function test_pwa_and_social_metadata_use_village_logo_when_configured(): void
    {
        $this->assertSame(
            config('app.theme_version'),
            VillageTheme::query()->where('slug', 'nextsid-ui')->value('version'),
        );

        Storage::fake('public');
        $logoPath = UploadedFile::fake()
            ->image('lambang-desa.png', 256, 256)
            ->storePublicly('village-identities/desa-contoh', 'public');

        VillageIdentity::query()->create([
            'village_name' => 'Desa Contoh',
            'logo_path' => $logoPath,
        ]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<link rel="icon" href="([^"]+)">/', $html, $iconMatches));
        $this->assertStringStartsWith('/media/webp/', $iconMatches[1]);
        $this->assertSame(1, preg_match('/<meta property="og:image" content="([^"]+)">/', $html, $ogMatches));
        $this->assertSame(1, preg_match('/<meta name="twitter:image" content="([^"]+)">/', $html, $twitterMatches));
        $this->assertSame($ogMatches[1], $twitterMatches[1]);
        $this->assertSame(url($iconMatches[1]), $ogMatches[1]);

        $this->assertStringContainsString('<link rel="apple-touch-icon" href="/pwa/desa-contoh/icon-192.png">', $html);
        $this->assertStringContainsString('<meta name="mobile-web-app-capable" content="yes">', $html);
        $this->assertStringContainsString('<meta name="nextsid-app-path" content="/">', $html);
        $this->assertStringContainsString('<meta name="apple-mobile-web-app-title" content="Desa Contoh">', $html);
        $this->assertStringContainsString('<strong>Desa Contoh</strong>', $html);
        $this->assertStringContainsString('NextSID UI v'.config('app.theme_version').'</a>', $html);
        $this->assertStringContainsString('NextSID v'.config('app.version').'</a>', $html);
        $this->assertStringContainsString('href="https://github.com/nextsid-development/NextSID-tema" target="_blank"', $html);
        $this->assertStringContainsString('href="https://github.com/nextsid-development/NextSID" target="_blank"', $html);
        $this->assertStringContainsString('alt="Lambang Desa Contoh"', $html);

        $this->get('/pwa/desa-contoh/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('name', 'Desa Contoh')
            ->assertJsonPath('short_name', 'Desa Contoh')
            ->assertJsonPath('icons.0.src', route('village.icon', ['village' => 'desa-contoh', 'size' => 192]))
            ->assertJsonPath('icons.0.sizes', '192x192')
            ->assertJsonPath('icons.0.type', 'image/png')
            ->assertJsonPath('icons.1.sizes', '512x512');

        $iconResponse = $this->get('/pwa/desa-contoh/icon-192.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $icon = imagecreatefromstring($iconResponse->getContent());
        $this->assertSame(192, imagesx($icon));
        $this->assertSame(192, imagesy($icon));
        $corner = imagecolorsforindex($icon, imagecolorat($icon, 0, 0));
        $this->assertSame([244, 246, 250], [$corner['red'], $corner['green'], $corner['blue']]);
        imagedestroy($icon);
    }

    public function test_village_app_name_is_prefixed_when_identity_only_has_village_name(): void
    {
        VillageIdentity::query()->create([
            'village_name' => 'Contoh',
        ]);

        $this->get('/pwa/desa-contoh/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('name', 'Desa Contoh')
            ->assertJsonPath('short_name', 'Desa Contoh');
    }

    public function test_nextsid_brand_is_used_only_when_tenant_has_no_logo(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="icon" href="'.asset('branding/nextsid-badge.webp').'">', false)
            ->assertSee('<img class="pwa-startup-logo" src="'.asset('branding/nextsid-badge.webp').'" alt="Logo NextSID"', false);

        $this->get('/pwa/desa-contoh/icon-192.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_admin_sign_in_page_is_private_and_uses_village_pwa_metadata(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('<link rel="manifest" href="/pwa/desa-contoh/manifest.webmanifest">', false)
            ->assertSee('<meta name="nextsid-app-path" content="/">', false)
            ->assertSee('<link rel="icon" href="'.asset('branding/nextsid-badge.webp').'">', false);

        $this->get('/pwa/desa-contoh/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('icons.0.src', route('village.icon', ['village' => 'desa-contoh', 'size' => 192]))
            ->assertJsonPath('icons.1.src', route('village.icon', ['village' => 'desa-contoh', 'size' => 512]));
    }

    public function test_article_social_image_uses_the_article_photo(): void
    {
        Storage::fake('public');
        $imagePath = UploadedFile::fake()
            ->image('berita-desa.png', 1200, 630)
            ->storePublicly('web-articles/desa-contoh', 'public');
        $category = WebCategory::query()->create([
            'name' => 'Berita Desa',
            'slug' => 'berita-desa',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        WebArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Kegiatan Desa',
            'slug' => 'kegiatan-desa',
            'excerpt' => 'Ringkasan kegiatan desa.',
            'body' => 'Berita kegiatan desa.',
            'image_path' => $imagePath,
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $html = $this->get('/artikel/kegiatan-desa')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<meta property="og:image" content="([^"]+)">/', $html, $ogMatches));
        $this->assertSame(1, preg_match('/<meta name="twitter:image" content="([^"]+)">/', $html, $twitterMatches));
        $this->assertStringStartsWith('/media/webp/', parse_url($ogMatches[1], PHP_URL_PATH));
        $this->assertSame($ogMatches[1], $twitterMatches[1]);
        $this->assertStringContainsString('<meta property="og:image:alt" content="Foto berita: Kegiatan Desa">', $html);
        $this->assertStringNotContainsString('<p class="lead">Ringkasan kegiatan desa.</p>', $html);
        $this->assertStringContainsString('Berita kegiatan desa.', $html);
    }

    public function test_public_home_does_not_expose_database_name_and_json_ld_escapes_markup(): void
    {
        $databaseName = app(VillageRegistry::class)->default()['database'];
        VillageIdentity::query()->create([
            'village_name' => 'Desa </script><script>alert(1)</script>',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee($databaseName)
            ->assertSee('\u003C/script\u003E', false)
            ->assertDontSee('</script><script>alert', false);
    }

    public function test_subpath_tenant_manifest_uses_its_own_start_scope(): void
    {
        $this->get('/pwa/desa-kedua/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('start_url', '/desa-kedua')
            ->assertJsonPath('scope', '/desa-kedua');
    }
}
