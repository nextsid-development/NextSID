<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageModule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageModuleTest extends TestCase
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

    public function test_administrator_can_enable_and_disable_available_modules(): void
    {
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $this->loginAs($administrator->email);

        $this->get('/admin/modul')
            ->assertOk()
            ->assertSee('Status modul NextSID')
            ->assertSee('Segera');

        $penduduk = VillageModule::query()->findOrFail('kependudukan');
        $this->patch('/admin/modul/kependudukan', ['is_enabled' => '0'])
            ->assertRedirect('/admin/modul');
        $this->assertDatabaseHas('village_modules', ['key' => 'kependudukan', 'is_enabled' => false]);

        $this->patch('/admin/modul/kependudukan', ['is_enabled' => '1'])
            ->assertRedirect('/admin/modul');
        $this->assertDatabaseHas('village_modules', ['key' => 'kependudukan', 'is_enabled' => true]);

        $kehadiran = VillageModule::query()->findOrFail('kehadiran');
        $this->from('/admin/modul')
            ->patch('/admin/modul/'.$kehadiran->key, ['is_enabled' => '0'])
            ->assertRedirect('/admin/modul');
        $this->assertDatabaseHas('village_modules', ['key' => 'kehadiran', 'is_available' => true, 'is_enabled' => false]);
        $this->patch('/admin/modul/'.$kehadiran->key, ['is_enabled' => '1'])
            ->assertRedirect('/admin/modul');
        $this->assertDatabaseHas('village_modules', ['key' => 'kehadiran', 'is_available' => true, 'is_enabled' => true]);
    }

    public function test_disabled_module_is_hidden_and_direct_access_is_not_found(): void
    {
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        VillageModule::query()->where('key', 'kependudukan')->update(['is_enabled' => false]);
        $this->loginAs($administrator->email);

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('Data penduduk', false)
            ->assertDontSee('href="/admin/statistik-kependudukan"', false);
        $this->get('/admin/penduduk')->assertNotFound();
        $this->get('/admin/statistik-kependudukan')->assertNotFound();
    }

    public function test_operator_cannot_change_modules(): void
    {
        $operator = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'Operator#2026!Secure',
            'role' => 'operator',
            'is_admin' => false,
            'is_active' => true,
        ]);
        $this->loginAs($operator->email, 'Operator#2026!Secure');

        $this->get('/admin/modul')->assertForbidden();
        $this->patch('/admin/modul/kependudukan', ['is_enabled' => '0'])->assertForbidden();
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
