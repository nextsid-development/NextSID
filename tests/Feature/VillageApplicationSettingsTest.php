<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageApplicationSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageApplicationSettingsTest extends TestCase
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

    public function test_administrator_can_disable_and_reenable_only_the_public_portal(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/aplikasi')
            ->assertOk()
            ->assertSee('Akses portal publik')
            ->assertSee('/admin/aplikasi');

        $this->put('/admin/aplikasi', [
            'public_site_enabled' => '0',
            'maintenance_message' => 'Perbaikan layanan desa.',
        ])->assertRedirect('/admin/aplikasi');

        $this->assertFalse(VillageApplicationSetting::query()->findOrFail(1)->public_site_enabled);
        $this->get('/')
            ->assertStatus(503)
            ->assertSee('Perbaikan layanan desa.')
            ->assertHeader('Retry-After', '3600');
        $this->get('/'.config('villages.default'))->assertStatus(503);
        $this->get('/artikel')->assertStatus(503);
        $this->get('/admin')->assertOk();
        $this->assertDatabaseCount('web_daily_visitors', 0);

        $this->put('/admin/aplikasi', [
            'public_site_enabled' => '1',
            'maintenance_message' => 'Perbaikan layanan desa.',
        ])->assertRedirect('/admin/aplikasi');

        $this->assertTrue(VillageApplicationSetting::query()->findOrFail(1)->public_site_enabled);
        $this->get('/')->assertOk();
    }

    public function test_public_portal_cannot_be_disabled_without_a_maintenance_message(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->from('/admin/aplikasi')
            ->put('/admin/aplikasi', [
                'public_site_enabled' => '0',
                'maintenance_message' => '',
            ])
            ->assertRedirect('/admin/aplikasi');

        $this->assertTrue(VillageApplicationSetting::query()->findOrFail(1)->public_site_enabled);
    }

    public function test_operator_cannot_change_public_portal_availability(): void
    {
        $operator = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'correct horse battery staple',
            'role' => 'operator',
            'is_admin' => false,
            'is_active' => true,
        ]);
        $this->loginAs($operator->email);

        $this->get('/admin/aplikasi')->assertForbidden();
        $this->put('/admin/aplikasi', [
            'public_site_enabled' => '0',
            'maintenance_message' => 'Maintenance',
        ])->assertForbidden();
    }

    private function loginAs(string $email): void
    {
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'nextsid-'.config('villages.default').'-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}
