<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebArticle;
use App\Models\WebCategory;
use App\Models\WebSiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWebSiteSettingsTest extends TestCase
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

    public function test_admin_controls_public_article_pagination(): void
    {
        $category = WebCategory::create([
            'name' => 'Informasi',
            'slug' => 'informasi',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        foreach (range(1, 5) as $number) {
            WebArticle::create([
                'category_id' => $category->id,
                'title' => 'Berita '.$number,
                'slug' => 'berita-'.$number,
                'body' => 'Isi berita.',
                'status' => WebArticle::STATUS_PUBLISHED,
                'published_at' => now()->subSeconds(5 - $number),
            ]);
        }

        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/admin-web/pengaturan')
            ->assertOk()
            ->assertSee('Pengaturan halaman web')
            ->assertSee('Jumlah artikel per halaman')
            ->assertSee('value="8"', false);
        $this->put('/admin/admin-web/pengaturan', [
            'articles_per_page' => 2,
        ])->assertRedirect('/admin/admin-web/pengaturan');

        $this->assertSame(2, WebSiteSetting::query()->findOrFail(1)->articles_per_page);
        $this->get('/artikel')
            ->assertOk()
            ->assertSee('Berita 5')
            ->assertSee('Berita 4')
            ->assertDontSee('Berita 3');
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
