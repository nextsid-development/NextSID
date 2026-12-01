<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebArticle;
use App\Models\WebCategory;
use App\Models\WebMenuItem;
use App\Models\WebSocialLink;
use App\Models\WebTicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWebPresentationTest extends TestCase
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

    public function test_admin_can_build_public_menu_hierarchies_and_unsafe_external_links_are_rejected(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/admin-web/menu')
            ->assertOk()
            ->assertSee('Navigasi portal publik')
            ->assertSee('Beranda')
            ->assertSee('Artikel');
        $this->get('/admin/admin-web/menu/create')
            ->assertOk()
            ->assertSee('Pengaturan item navigasi');

        $this->post('/admin/admin-web/menu', [
            'title' => 'Layanan',
            'link_type' => 'none',
            'sort_order' => 2,
            'is_active' => '1',
        ])->assertRedirect('/admin/admin-web/menu');
        $parent = WebMenuItem::query()->where('title', 'Layanan')->firstOrFail();

        $this->post('/admin/admin-web/menu', [
            'title' => 'Baca artikel',
            'parent_id' => $parent->id,
            'link_type' => 'internal',
            'url' => 'artikel',
            'sort_order' => 3,
            'is_active' => '1',
        ])->assertRedirect('/admin/admin-web/menu');
        $child = WebMenuItem::query()->where('title', 'Baca artikel')->firstOrFail();

        $this->get('/')
            ->assertOk()
            ->assertSee('Layanan')
            ->assertSee('Baca artikel')
            ->assertSee('href="/artikel"', false);

        $this->from('/admin/admin-web/menu/'.$parent->id.'/edit')
            ->put('/admin/admin-web/menu/'.$parent->id, [
                'title' => 'Layanan',
                'parent_id' => $child->id,
                'link_type' => 'none',
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/admin-web/menu/'.$parent->id.'/edit');
        $this->assertDatabaseHas('web_menu_items', [
            'id' => $parent->id,
            'parent_id' => null,
        ]);

        $this->from('/admin/admin-web/menu/create')
            ->post('/admin/admin-web/menu', [
                'title' => 'Tautan berbahaya',
                'link_type' => 'external',
                'url' => 'javascript:alert(1)',
                'sort_order' => 4,
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/admin-web/menu/create');
        $this->assertDatabaseMissing('web_menu_items', ['title' => 'Tautan berbahaya']);
    }

    public function test_social_links_and_tickers_are_tenant_content_and_render_safely_on_the_portal(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $category = WebCategory::create([
            'name' => 'Informasi',
            'slug' => 'informasi',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $article = WebArticle::create([
            'category_id' => $category->id,
            'title' => 'Jadwal Pelayanan',
            'slug' => 'jadwal-pelayanan',
            'body' => 'Jadwal kantor desa.',
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/admin-web/media-sosial')
            ->assertOk()
            ->assertSee('Tautan media sosial');
        $this->get('/admin/admin-web/media-sosial/create')
            ->assertOk()
            ->assertSee('Informasi media sosial');
        $this->post('/admin/admin-web/media-sosial', [
            'name' => 'Facebook Desa',
            'platform' => 'Facebook',
            'url' => 'https://facebook.com/desa',
            'sort_order' => 1,
            'is_active' => '1',
            'icon' => UploadedFile::fake()->image('facebook.png'),
        ])->assertRedirect('/admin/admin-web/media-sosial');

        $socialLink = WebSocialLink::query()->firstOrFail();
        $this->assertNotNull($socialLink->image_path);
        $imagePath = $socialLink->image_path;
        $this->get('/admin/admin-web/media-sosial/'.$socialLink->id.'/edit')
            ->assertOk()
            ->assertSee('Ubah media sosial');
        Storage::disk('public')->assertExists($socialLink->image_path);
        $this->get('/')
            ->assertOk()
            ->assertSee('Facebook Desa')
            ->assertSee('https://facebook.com/desa')
            ->assertDontSee('<h2 class="card-title">Media Sosial</h2>', false);

        $this->put('/admin/admin-web/media-sosial/'.$socialLink->id, [
            'name' => 'Facebook Desa',
            'platform' => 'Facebook',
            'url' => 'https://facebook.com/desa',
            'sort_order' => 1,
            'is_active' => '1',
            'remove_icon' => '1',
        ])->assertRedirect('/admin/admin-web/media-sosial');
        $this->assertNull($socialLink->fresh()->image_path);
        Storage::disk('public')->assertMissing($imagePath);

        $this->get('/admin/admin-web/teks-berjalan')
            ->assertOk()
            ->assertSee('Informasi berjalan pada portal');
        $this->get('/admin/admin-web/teks-berjalan/create')
            ->assertOk()
            ->assertSee('Pesan informasi berjalan');
        $this->post('/admin/admin-web/teks-berjalan', [
            'text' => '<script>alert(1)</script> Jadwal terbaru',
            'link_type' => 'internal',
            'article_id' => $article->id,
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect('/admin/admin-web/teks-berjalan');

        $ticker = WebTicker::query()->firstOrFail();
        $this->assertSame($article->id, $ticker->article_id);
        $this->get('/admin/admin-web/teks-berjalan/'.$ticker->id.'/edit')
            ->assertOk()
            ->assertSee('Ubah teks berjalan');
        $this->get('/')
            ->assertOk()
            ->assertSee('Informasi berjalan')
            ->assertSeeInOrder([
                'class="village-ticker-window"',
                'class="village-ticker-social"',
                'aria-label="Facebook Desa"',
            ], false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Jadwal terbaru', false)
            ->assertSee('/artikel/jadwal-pelayanan', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->from('/admin/admin-web/teks-berjalan')
            ->post('/admin/admin-web/teks-berjalan', [
                'text' => 'Tautan berbahaya',
                'link_type' => 'external',
                'url' => 'javascript:alert(1)',
                'sort_order' => 2,
                'is_active' => '1',
            ])->assertRedirect('/admin/admin-web/teks-berjalan');
        $this->assertDatabaseMissing('web_tickers', ['text' => 'Tautan berbahaya']);
    }

    public function test_public_search_finds_published_articles_pages_and_superapp_features(): void
    {
        $category = WebCategory::create([
            'name' => 'Berita Desa',
            'slug' => 'berita-desa',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        WebArticle::create([
            'category_id' => $category->id,
            'title' => 'Jadwal Pelayanan Terbaru',
            'slug' => 'jadwal-pelayanan-terbaru',
            'excerpt' => 'Informasi jadwal pelayanan.',
            'body' => 'Pelayanan dibuka setiap hari kerja.',
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        WebArticle::create([
            'category_id' => $category->id,
            'title' => 'Jadwal Draft Internal',
            'slug' => 'jadwal-draft-internal',
            'body' => 'Jadwal yang belum diterbitkan.',
            'status' => WebArticle::STATUS_DRAFT,
        ]);
        WebMenuItem::create([
            'title' => 'Jadwal Pelayanan Warga',
            'link_type' => 'internal',
            'url' => 'layanan',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->get('/cari?q=jadwal')
            ->assertOk()
            ->assertSee('Jadwal Pelayanan Terbaru')
            ->assertSee('Jadwal Pelayanan Warga')
            ->assertDontSee('Jadwal Draft Internal')
            ->assertSee('href="/layanan"', false);

        $this->get('/cari?q=lapak')
            ->assertOk()
            ->assertSee('Lapak Desa')
            ->assertSee('href="/lapak"', false);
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
