<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebArticle;
use App\Models\WebCategory;
use App\Services\PublicWebpImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicArticleFooterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
    }

    public function test_public_article_footer_has_adjacent_related_and_share_links_for_current_domain(): void
    {
        Storage::fake('public');
        $category = $this->category('Berita');
        $otherCategory = $this->category('Pengumuman');
        $author = User::factory()->create(['name' => 'Editor Desa']);
        $imagePath = UploadedFile::fake()
            ->image('artikel.png', 1200, 800)
            ->storePublicly('web-articles/desa-contoh', 'public');

        $this->article($category, 'Artikel lama', 'artikel-lama', '2026-01-01 10:00:00');
        $currentArticle = $this->article($category, 'Artikel aktif', 'artikel-aktif', '2026-01-02 10:00:00', $imagePath);
        $currentArticle->update([
            'created_by' => $author->id,
            'excerpt' => str_repeat('Ringkasan artikel desa dengan detail. ', 8),
        ]);
        $this->article($category, 'Artikel baru', 'artikel-baru', '2026-01-03 10:00:00');
        $this->article($category, 'Berita terkait', 'berita-terkait', '2026-01-04 10:00:00');
        $this->article($otherCategory, 'Berita kategori lain', 'kategori-lain', '2026-01-05 10:00:00');
        WebArticle::query()->where('slug', 'berita-terkait')->update(['view_count' => 100]);

        $response = $this->get('https://desa-contoh.example.test/artikel/artikel-aktif')
            ->assertOk()
            ->assertSee('<h1 class="article-page-title">Artikel aktif</h1>', false)
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('<li aria-current="page"><span>Berita</span></li>', false)
            ->assertSee('Editor Desa')
            ->assertSee('02-01-2026 10:00')
            ->assertSee('class="pFoot"', false)
            ->assertSee('Artikel lebih lama')
            ->assertSee('href="/artikel/artikel-lama"', false)
            ->assertSee('Artikel lebih baru')
            ->assertSee('href="/artikel/artikel-baru"', false)
            ->assertSee('Ikuti di Google')
            ->assertSee('https://www.google.com/preferences/source?q=desa-contoh.example.test', false)
            ->assertSee('https://www.facebook.com/sharer/sharer.php?u=', false)
            ->assertSee('https://api.whatsapp.com/send?text=', false)
            ->assertSee('https://t.me/share/url?url=', false)
            ->assertSee('https://twitter.com/intent/tweet?url=', false)
            ->assertSee('data-copy-article-link="https://desa-contoh.example.test/artikel/artikel-aktif"', false)
            ->assertSee('data-article-share-open', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('https://www.linkedin.com/sharing/share-offsite/?url=', false)
            ->assertSee('https://www.pinterest.com/pin/create/button/?url=', false)
            ->assertSee('https://www.reddit.com/submit?url=', false)
            ->assertSee('mailto:?subject=', false)
            ->assertSee('class="pFoot-google-icon"', false)
            ->assertSee('Artikel terkait')
            ->assertSee('Berita terkait')
            ->assertSee('Postingan populer')
            ->assertSee('data-article-sidebar-tab', false)
            ->assertSee('Random')
            ->assertSee('Kategori & Topik')
            ->assertSee('Arsip Artikel');
        $expectedOpenGraphImage = url(app(PublicWebpImages::class)->url($imagePath));
        $response->assertSee('<meta property="og:image" content="'.$expectedOpenGraphImage.'">', false);

        $content = $response->getContent();
        $articleRowPosition = strpos($content, '<div class="row g-4">');
        $articleColumnPosition = strpos($content, '<div class="col-lg-8">', $articleRowPosition);
        $articleHeaderPosition = strpos($content, 'class="article-page-header"');
        $articleSidebarPosition = strpos($content, 'aria-label="Artikel populer, kategori, dan arsip"');
        $this->assertIsInt($articleRowPosition);
        $this->assertIsInt($articleColumnPosition);
        $this->assertIsInt($articleHeaderPosition);
        $this->assertIsInt($articleSidebarPosition);
        $this->assertLessThan($articleColumnPosition, $articleRowPosition);
        $this->assertLessThan($articleHeaderPosition, $articleColumnPosition);
        $this->assertLessThan($articleSidebarPosition, $articleHeaderPosition);

        $this->assertSame(1, preg_match('/<meta name="description" content="([^"]*)"/', $content, $descriptionMatch));
        $description = html_entity_decode($descriptionMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertLessThanOrEqual(150, mb_strlen($description, 'UTF-8'));

        $popularPosition = strpos($content, 'Postingan populer');
        $categoryPosition = strpos($content, 'Kategori &amp; Topik');
        $archivePosition = strpos($content, 'Arsip Artikel');
        $popularPanelPosition = strpos($content, 'id="article-popular-panel"');
        $randomPanelPosition = strpos($content, 'id="article-random-panel"');
        $relatedHeadingPosition = strpos($content, 'id="related-articles-heading"');

        $this->assertIsInt($popularPosition);
        $this->assertIsInt($categoryPosition);
        $this->assertIsInt($archivePosition);
        $this->assertIsInt($popularPanelPosition);
        $this->assertIsInt($randomPanelPosition);
        $this->assertIsInt($relatedHeadingPosition);
        $this->assertLessThan($categoryPosition, $popularPosition);
        $this->assertLessThan($archivePosition, $categoryPosition);

        $popularPanel = substr($content, $popularPanelPosition, $randomPanelPosition - $popularPanelPosition);
        $mostReadPosition = strpos($popularPanel, 'Berita terkait');
        $lessReadPosition = strpos($popularPanel, 'Artikel baru');
        $this->assertIsInt($mostReadPosition);
        $this->assertIsInt($lessReadPosition);
        $this->assertLessThan($lessReadPosition, $mostReadPosition);

        $relatedSectionEnd = strpos($content, '</section>', $relatedHeadingPosition);
        $this->assertIsInt($relatedSectionEnd);
        $relatedSection = substr($content, $relatedHeadingPosition, $relatedSectionEnd - $relatedHeadingPosition);
        $this->assertStringNotContainsString('Berita kategori lain', $relatedSection);

        $this->article($category, 'Berita tambahan satu', 'berita-tambahan-satu', '2026-01-05 10:00:00');
        $this->article($category, 'Berita tambahan dua', 'berita-tambahan-dua', '2026-01-06 10:00:00');
        $this->article($category, 'Berita tambahan tiga', 'berita-tambahan-tiga', '2026-01-07 10:00:00');
        $sixRelatedContent = $this->get('https://desa-contoh.example.test/artikel/artikel-aktif')
            ->assertOk()
            ->getContent();
        $sixRelatedHeadingPosition = strpos($sixRelatedContent, 'id="related-articles-heading"');
        $sixRelatedSectionEnd = strpos($sixRelatedContent, '</section>', $sixRelatedHeadingPosition);
        $this->assertIsInt($sixRelatedHeadingPosition);
        $this->assertIsInt($sixRelatedSectionEnd);
        $sixRelatedSection = substr($sixRelatedContent, $sixRelatedHeadingPosition, $sixRelatedSectionEnd - $sixRelatedHeadingPosition);
        $this->assertSame(6, substr_count($sixRelatedSection, 'class="pFoot-related-card"'));
    }

    private function category(string $name): WebCategory
    {
        return WebCategory::query()->create([
            'name' => $name,
            'slug' => str($name)->slug(),
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function article(WebCategory $category, string $title, string $slug, string $publishedAt, ?string $imagePath = null): WebArticle
    {
        return WebArticle::query()->create([
            'category_id' => $category->id,
            'title' => $title,
            'slug' => $slug,
            'body' => 'Isi artikel.',
            'image_path' => $imagePath,
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => Carbon::parse($publishedAt),
        ]);
    }
}
