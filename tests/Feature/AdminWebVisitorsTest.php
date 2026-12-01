<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebDailyVisitor;
use App\Models\WebWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWebVisitorsTest extends TestCase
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

    public function test_public_session_is_counted_once_per_day_and_count_is_available_to_widget(): void
    {
        WebWidget::query()
            ->where('widget_key', 'statistik_pengunjung')
            ->update(['is_active' => true]);

        $response = $this->get('/')
            ->assertOk()
            ->assertSee('Kunjungan portal')
            ->assertSee('1');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === 'nextsid-desa-contoh-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
        $this->get('/artikel')->assertOk();
        $this->get('/galeri')->assertOk();

        $this->assertDatabaseCount('web_daily_visitors', 1);
        $this->assertSame(1, (int) WebDailyVisitor::query()->whereDate('visit_date', now()->toDateString())->value('visit_count'));
    }

    public function test_admin_can_view_period_totals_without_counting_logged_in_page_views(): void
    {
        WebDailyVisitor::create([
            'visit_date' => now()->toDateString(),
            'visit_count' => 3,
        ]);
        WebDailyVisitor::create([
            'visit_date' => now()->subDay()->toDateString(),
            'visit_count' => 5,
        ]);

        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/admin-web/pengunjung')
            ->assertOk()
            ->assertSee('Statistik pengunjung')
            ->assertSee('Semua waktu')
            ->assertSee('8');
        $this->get('/admin/admin-web/pengunjung?period=week')
            ->assertOk()
            ->assertSee('Minggu ini')
            ->assertSee('8');
        $this->get('/')->assertOk();

        $this->assertSame(3, (int) WebDailyVisitor::query()->whereDate('visit_date', now()->toDateString())->value('visit_count'));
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
