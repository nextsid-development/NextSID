<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageModule;
use App\Models\WebArticle;
use App\Models\WebCategory;
use App\Models\WebComment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWebCommentsTest extends TestCase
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

    public function test_public_comments_wait_for_moderation_and_admin_can_reply_and_delete_thread(): void
    {
        $article = $this->publishedArticle();

        $this->get('/artikel/'.$article->slug)
            ->assertOk()
            ->assertSee('Verifikasi keamanan')
            ->assertSee('name="captcha_token"', false);

        $this->postWithCaptcha('/artikel/'.$article->slug.'/komentar', [
            'author_name' => 'Warga',
            'author_email' => 'warga@example.test',
            'author_phone' => '08123456789',
            'body' => '<script>alert(1)</script>'.PHP_EOL.'Terima kasih informasinya.',
        ])->assertRedirect('/artikel/'.$article->slug.'#komentar');

        $comment = WebComment::query()->firstOrFail();
        $this->assertSame(WebComment::STATUS_PENDING, $comment->status);
        $this->get('/artikel/'.$article->slug)
            ->assertOk()
            ->assertDontSee('Terima kasih informasinya.')
            ->assertSee('Komentar akan ditampilkan setelah ditinjau admin desa.');

        WebComment::create([
            'article_id' => $article->id,
            'author_name' => 'Warga lain',
            'body' => 'Komentar yang sudah disetujui.',
            'status' => WebComment::STATUS_APPROVED,
        ]);

        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Perlu ditindaklanjuti')
            ->assertSee('Komentar menunggu moderasi')
            ->assertSee('href="/admin/admin-web/komentar?status=pending"', false)
            ->assertSee('aria-label="Notifikasi, 1 perlu ditindaklanjuti"', false)
            ->assertSee('class="admin-notification-indicator"', false)
            ->assertSee('>1</span>', false);
        $this->get('/admin/admin-web/komentar')
            ->assertOk()
            ->assertSee('Moderasi komentar artikel')
            ->assertSee('Warga');

        $this->patch('/admin/admin-web/komentar/'.$comment->id.'/status', [
            'status' => WebComment::STATUS_APPROVED,
        ])->assertRedirect('/admin/admin-web/komentar');
        $this->get('/admin/admin-web/komentar/'.$comment->id)
            ->assertOk()
            ->assertSee('Balas komentar');
        $this->post('/admin/admin-web/komentar/'.$comment->id.'/balas', [
            'body' => 'Terima kasih, informasi sudah diperbarui.',
        ])->assertRedirect('/admin/admin-web/komentar/'.$comment->id);

        $this->get('/artikel/'.$article->slug)
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('Terima kasih, informasi sudah diperbarui.')
            ->assertDontSee('<script>alert(1)</script>', false);

        $reply = WebComment::query()->where('parent_id', $comment->id)->firstOrFail();
        $this->delete('/admin/admin-web/komentar/'.$comment->id)
            ->assertRedirect('/admin/admin-web/komentar');
        $this->assertDatabaseMissing('web_comments', ['id' => $comment->id]);
        $this->assertDatabaseMissing('web_comments', ['id' => $reply->id]);
    }

    public function test_closed_article_comments_cannot_be_submitted_or_displayed(): void
    {
        $article = $this->publishedArticle(['comments_enabled' => false]);

        $this->get('/artikel/'.$article->slug)
            ->assertOk()
            ->assertDontSee('Kirim komentar');
        $this->post('/artikel/'.$article->slug.'/komentar', [
            'author_name' => 'Warga',
            'body' => 'Komentar pada artikel tertutup.',
        ])->assertNotFound();

        $this->assertDatabaseCount('web_comments', 0);
    }

    public function test_comment_submission_requires_captcha(): void
    {
        $article = $this->publishedArticle();

        $this->post('/artikel/'.$article->slug.'/komentar', [
            'author_name' => 'Warga',
            'body' => 'Komentar tanpa verifikasi.',
        ])->assertSessionHasErrors(['captcha_token', 'captcha_answer']);

        $this->assertDatabaseCount('web_comments', 0);
    }

    public function test_dashboard_hides_moderation_queue_when_admin_web_is_disabled(): void
    {
        $article = $this->publishedArticle();
        WebComment::create([
            'article_id' => $article->id,
            'author_name' => 'Warga',
            'body' => 'Menunggu moderasi.',
            'status' => WebComment::STATUS_PENDING,
        ]);
        VillageModule::query()->whereKey('admin-web')->update(['is_enabled' => false]);

        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('Komentar menunggu moderasi')
            ->assertDontSee('href="/admin/admin-web/komentar?status=pending"', false);
    }

    private function publishedArticle(array $attributes = []): WebArticle
    {
        $category = WebCategory::create([
            'name' => 'Informasi',
            'slug' => 'informasi',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return WebArticle::create([
            'category_id' => $category->id,
            'title' => 'Berita Desa',
            'slug' => 'berita-desa',
            'body' => 'Isi berita.',
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => now(),
            ...$attributes,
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
