<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TenantProvisioner;
use App\Support\VillageRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TenantProvisioningTest extends TestCase
{
    use RefreshDatabase;

    private bool $installerKeyExisted = false;

    private bool $platformPasswordExisted = false;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'session.driver' => 'database',
            'session.connection' => 'sqlite',
            'installer.bootstrap_key' => str_repeat('a', 64),
        ]);

        $this->installerKeyExisted = is_file(storage_path('app/private/installer.key'));
        $this->platformPasswordExisted = is_file(storage_path('app/private/platform-provisioner.hash'));
    }

    protected function tearDown(): void
    {
        if (! $this->installerKeyExisted) {
            File::delete(storage_path('app/private/installer.key'));
        }

        if (! $this->platformPasswordExisted) {
            File::delete(storage_path('app/private/platform-provisioner.hash'));
        }

        parent::tearDown();
    }

    public function test_first_run_redirects_to_installer_when_no_tenants_are_configured(): void
    {
        $registry = \Mockery::mock(VillageRegistry::class);
        $registry->shouldReceive('all')->andReturn([]);
        $this->app->instance(VillageRegistry::class, $registry);

        $this->get('/')
            ->assertRedirect('/install');

        $this->get('/install')
            ->assertOk()
            ->assertSee('Instal NextSID')
            ->assertSee('PHP 8.4 atau lebih baru')
            ->assertSee('GD dengan dukungan WebP lossless')
            ->assertSee('installer_token', false)
            ->assertSee('installer_access_key', false)
            ->assertDontSee(str_repeat('a', 64))
            ->assertSee('Akun administrator desa');
    }

    public function test_installer_rejects_incomplete_submission_without_connecting_to_database(): void
    {
        $registry = \Mockery::mock(VillageRegistry::class);
        $registry->shouldReceive('all')->andReturn([]);
        $this->app->instance(VillageRegistry::class, $registry);

        $form = $this->get('/install')->assertOk();
        preg_match('/name="installer_token" value="([^"]+)"/', $form->getContent(), $matches);

        $this->assertArrayHasKey(1, $matches);

        $this->post('/install', [
            'installer_access_key' => str_repeat('a', 64),
            'installer_token' => $matches[1],
        ])
            ->assertUnprocessable()
            ->assertSee('Instalasi belum dapat dilanjutkan.');
    }

    public function test_installer_rejects_missing_or_incorrect_bootstrap_key(): void
    {
        $registry = \Mockery::mock(VillageRegistry::class);
        $registry->shouldReceive('all')->andReturn([]);
        $this->app->instance(VillageRegistry::class, $registry);

        $this->get('/install')
            ->assertOk()
            ->assertSee('installer_access_key', false);

        $this->post('/install', ['installer_access_key' => str_repeat('b', 64)])
            ->assertForbidden();
    }

    public function test_installer_is_unavailable_without_a_strong_bootstrap_key(): void
    {
        config(['installer.bootstrap_key' => '']);
        $registry = \Mockery::mock(VillageRegistry::class);
        $registry->shouldReceive('all')->andReturn([]);
        $this->app->instance(VillageRegistry::class, $registry);

        $this->get('/install')
            ->assertStatus(503)
            ->assertSee('NEXTSID_INSTALLER_KEY');
    }

    public function test_installer_is_closed_after_a_tenant_exists(): void
    {
        $this->get('/install')->assertNotFound();
    }

    public function test_administrator_can_view_the_tenant_registry_and_setup_form(): void
    {
        $admin = User::factory()->create([
            'email' => 'tenant-admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);

        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $admin->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === 'nextsid-desa-contoh-session');

        $this->assertNotNull($sessionCookie);

        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption()
            ->get('/admin/tenants')
            ->assertOk()
            ->assertSee('Tenant dan Desa')
            ->assertSee('Desa Contoh')
            ->assertSee('Siapkan kunci pengelola server')
            ->assertDontSee('Pasang tenant baru');

        $this->post('/admin/tenants/platform-access', [
            'platform_password' => 'platform access key',
            'platform_password_confirmation' => 'platform access key',
        ])->assertRedirect('/admin/tenants');

        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption()
            ->get('/admin/tenants')
            ->assertOk()
            ->assertSee('Pasang tenant baru')
            ->assertSee('Database yang sudah berisi tabel akan ditolak');

        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption()
            ->post('/admin/tenants', [
                'name' => 'Desa Duplikat',
                'slug' => 'desa-duplikat',
                'database' => 'nextsid_desa_contoh',
                'domains' => '',
                'create_database' => '0',
                'admin_name' => 'Admin Baru',
                'admin_email' => 'admin-baru@example.test',
                'admin_password' => 'strong-password-123',
                'admin_password_confirmation' => 'strong-password-123',
                'platform_password' => 'platform access key',
            ])
            ->assertRedirect('/admin/tenants');

        try {
            app(TenantProvisioner::class)->addTenant([
                'slug' => 'desa-duplikat',
                'database' => 'nextsid_desa_contoh',
            ], [], 'platform access key');
        } catch (ValidationException $exception) {
            $this->assertSame([
                'database' => ['Database tersebut sudah dipakai tenant lain.'],
            ], $exception->errors());

            return;
        }

        $this->fail('Tenant provisioning should reject a database already assigned to another village.');
    }

    public function test_registry_reads_new_tenants_from_the_ignored_tenant_directory(): void
    {
        $directory = config('villages.path').DIRECTORY_SEPARATOR.'uji-registry';
        File::ensureDirectoryExists($directory);

        try {
            File::put($directory.DIRECTORY_SEPARATOR.'village.json', json_encode([
                'name' => 'Desa Uji Registry',
                'database' => 'nextsid_uji_registry',
                'domains' => ['uji.example.test'],
            ], JSON_THROW_ON_ERROR));

            $village = app(VillageRegistry::class)->find('uji-registry');

            $this->assertSame('Desa Uji Registry', $village['name']);
            $this->assertSame('nextsid_uji_registry', $village['database']);
            $this->assertContains('uji-registry', array_column(app(VillageRegistry::class)->all(), 'slug'));
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
