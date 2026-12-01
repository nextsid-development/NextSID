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
        $pageOne = $this->get('/artikel')->assertOk();
        $this->assertSame(['Berita 5', 'Berita 4'], $this->articleIndexTitles($pageOne->getContent()));
        $pageTwo = $this->get('/artikel?page=2')->assertOk();
        $this->assertSame(['Berita 3', 'Berita 2'], $this->articleIndexTitles($pageTwo->getContent()));
    }

    /**
     * @return list<string>
     */
    private function articleIndexTitles(string $html): array
    {
        $document = new \DOMDocument;
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);
        try {
            $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlErrorSetting);
        }
        $xpath = new \DOMXPath($document);
        $links = $xpath->query(
            '//section[contains(concat(" ", normalize-space(@class), " "), " article-index-page ")]'
            .'//article[contains(concat(" ", normalize-space(@class), " "), " nextsid-news-small-card ")]//h3/a'
        );

        return array_map(
            fn (\DOMElement $link): string => trim($link->textContent),
            iterator_to_array($links),
        );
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
