<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebArticle;
use App\Models\WebCategory;
use App\Models\WebGalleryAlbum;
use App\Models\WebGalleryImage;
use App\Models\WebSliderSetting;
use App\Services\PublicWebpImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWebSliderTest extends TestCase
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

    public function test_admin_can_upload_and_manage_an_article_feature_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $category = WebCategory::create([
            'name' => 'Berita',
            'slug' => 'berita',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/admin-web/artikel/create')
            ->assertOk()
            ->assertSee('Gambar utama');
        $this->post('/admin/admin-web/artikel', [
            'title' => 'Berita bergambar',
            'category_id' => $category->id,
            'excerpt' => 'Ringkasan berita.',
            'body' => 'Isi berita.',
            'status' => 'published',
            'image' => UploadedFile::fake()->image('berita.png'),
        ])->assertRedirect('/admin/admin-web/artikel/1/edit');

        $article = WebArticle::query()->firstOrFail();
        $firstPath = $article->image_path;
        $this->assertStringStartsWith('web-articles/desa-contoh/', $firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $articleIndex = $this->get('/artikel')->assertOk();
        $articleIndex->assertSee(app(PublicWebpImages::class)->url($firstPath), false);
        $articlePage = $this->get('/artikel/berita-bergambar')->assertOk();
        $articlePage->assertSee(app(PublicWebpImages::class)->url($firstPath), false);

        $this->put('/admin/admin-web/artikel/'.$article->id, [
            'title' => 'Berita bergambar',
            'category_id' => $category->id,
            'excerpt' => 'Ringkasan berita.',
            'body' => 'Isi berita.',
            'status' => 'published',
            'image' => UploadedFile::fake()->image('berita-baru.png'),
        ])->assertRedirect('/admin/admin-web/artikel/'.$article->id.'/edit');
        $secondPath = $article->fresh()->image_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $this->put('/admin/admin-web/artikel/'.$article->id, [
            'title' => 'Berita bergambar',
            'category_id' => $category->id,
            'excerpt' => 'Ringkasan berita.',
            'body' => 'Isi berita.',
            'status' => 'published',
            'remove_image' => '1',
        ])->assertRedirect('/admin/admin-web/artikel/'.$article->id.'/edit');
        $this->assertNull($article->fresh()->image_path);
        Storage::disk('public')->assertMissing($secondPath);

        $this->put('/admin/admin-web/artikel/'.$article->id, [
            'title' => 'Berita bergambar',
            'category_id' => $category->id,
            'excerpt' => 'Ringkasan berita.',
            'body' => 'Isi berita.',
            'status' => 'published',
            'image' => UploadedFile::fake()->image('berita-hapus.png'),
        ])->assertRedirect('/admin/admin-web/artikel/'.$article->id.'/edit');
        $thirdPath = $article->fresh()->image_path;

        $this->delete('/admin/admin-web/artikel/'.$article->id)
            ->assertRedirect('/admin/admin-web/artikel');
        $this->assertDatabaseMissing('web_articles', ['id' => $article->id]);
        Storage::disk('public')->assertMissing($thirdPath);
    }

    public function test_slider_uses_latest_featured_and_gallery_sources(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $category = WebCategory::create([
            'name' => 'Berita',
            'slug' => 'berita',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $firstPath = UploadedFile::fake()->image('lama.jpg')->storePublicly('web-articles/desa-contoh', 'public');
        $latestPath = UploadedFile::fake()->image('baru.jpg')->storePublicly('web-articles/desa-contoh', 'public');
        $firstArticle = WebArticle::create([
            'category_id' => $category->id,
            'title' => 'Artikel pilihan',
            'slug' => 'artikel-pilihan',
            'body' => 'Isi.',
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
            'is_featured' => true,
            'image_path' => $firstPath,
        ]);
        WebArticle::create([
            'category_id' => $category->id,
            'title' => 'Artikel terbaru',
            'slug' => 'artikel-terbaru',
            'body' => 'Isi.',
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => now(),
            'image_path' => $latestPath,
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/admin-web/slider')
            ->assertOk()
            ->assertSee('Pengaturan slider utama');
        $this->put('/admin/admin-web/slider', [
            'source' => 'latest',
            'image_count' => 1,
        ])->assertRedirect('/admin/admin-web/slider');
        $latestResponse = $this->get('/')
            ->assertOk()
            ->assertSee('nextsid-hero-slider', false);
        $latestResponse->assertSee(app(PublicWebpImages::class)->url($latestPath), false);

        $this->put('/admin/admin-web/slider', [
            'source' => 'featured',
            'image_count' => 1,
        ])->assertRedirect('/admin/admin-web/slider');
        $featuredResponse = $this->get('/')
            ->assertOk()
            ->assertSee('nextsid-hero-slider', false);
        $featuredResponse->assertSee(app(PublicWebpImages::class)->url($firstPath), false);

        $invalidGallerySetting = $this->from('/admin/admin-web/slider')
            ->put('/admin/admin-web/slider', [
                'source' => 'gallery',
                'image_count' => 1,
            ])
            ->assertRedirect('/admin/admin-web/slider');
        $this->assertTrue($invalidGallerySetting->getSession()->get('errors')->has('album_id'));
        $this->assertSame('featured', WebSliderSetting::query()->firstOrFail()->source);

        $album = WebGalleryAlbum::create([
            'title' => 'Kegiatan',
            'slug' => 'kegiatan',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        WebGalleryImage::create([
            'album_id' => $album->id,
            'title' => 'Foto kegiatan',
            'source_type' => 'url',
            'image_url' => 'https://example.com/kegiatan.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->put('/admin/admin-web/slider', [
            'source' => 'gallery',
            'album_id' => $album->id,
            'image_count' => 1,
        ])->assertRedirect('/admin/admin-web/slider');
        $this->get('/')
            ->assertOk()
            ->assertSee('Foto kegiatan')
            ->assertSee('https://example.com/kegiatan.jpg', false)
            ->assertSee('nextsid-hero-slider', false);

        $album->update(['is_active' => false]);
        $this->get('/')->assertOk()->assertDontSee('Foto kegiatan');

        $setting = WebSliderSetting::query()->firstOrFail();
        $this->assertSame('gallery', $setting->source);
        $this->assertSame($album->id, $setting->album_id);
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
