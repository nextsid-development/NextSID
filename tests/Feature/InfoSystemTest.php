<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfoSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'session.driver' => 'database',
            'session.connection' => 'sqlite',
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
        ]);
    }

    public function test_village_administrator_can_view_safe_runtime_diagnostics(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin')->assertOk()->assertSee('Info Sistem')->assertSee('/admin/info-sistem');

        $this->get('/admin/info-sistem')
            ->assertOk()
            ->assertSee('Versi dan konfigurasi runtime')
            ->assertSee('Kebutuhan ekstensi PHP')
            ->assertSee('Driver database tenant')
            ->assertDontSee(str_repeat('x', 32))
            ->assertDontSee('APP_KEY=');
    }

    public function test_operator_cannot_view_system_information(): void
    {
        $operator = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'correct horse battery staple',
            'role' => 'operator',
            'is_admin' => false,
            'is_active' => true,
        ]);
        $this->loginAs($operator->email);

        $this->get('/admin')->assertOk()->assertDontSee('/admin/info-sistem');
        $this->get('/admin/info-sistem')->assertForbidden();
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
