<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('NextSID')
            ->assertSee('Desa Contoh')
            ->assertSee('class="brand-copy"', false)
            ->assertSee('data-theme-menu-toggle', false)
            ->assertSee('data-theme-mode-toggle', false)
            ->assertSee('data-admin-font-size="decrease"', false)
            ->assertSee('data-admin-font-size="increase"', false)
            ->assertSee('data-admin-monochrome', false)
            ->assertSee('href="/data-wilayah"', false)
            ->assertSee('href="/data-statistik/golongan-darah"', false)
            ->assertSee('href="/petra"', false)
            ->assertSee('nextsid_desa_contoh')
            ->assertSee('NextSID UI')
            ->assertSee('href="/"', false);

        $this->assertSame(12, substr_count($response->getContent(), 'data-theme-color='));
        preg_match('/<section class="nextsid-superapp-grid".*?<\/section>/s', $response->getContent(), $quickGrid);
        $this->assertArrayHasKey(0, $quickGrid);
        $quickLinkOrder = array_map(
            fn (string $href): int|false => strpos($quickGrid[0], 'href="'.$href.'"'),
            ['/data-wilayah', '/lapak', '/data-statistik/golongan-darah', '/pembangunan', '/peraturan-desa', '/data-dpt', '/pengaduan', '/galeri', '/status-sdgs', '/status-idm', '/petra'],
        );
        $this->assertSame($quickLinkOrder, array_values(array_filter($quickLinkOrder, fn (int|false $position): bool => $position !== false)));
    }

    public function test_a_village_can_be_opened_by_its_folder_slug(): void
    {
        $this->get('/desa-contoh')
            ->assertOk()
            ->assertSee('Desa Contoh');
    }

    public function test_a_village_can_be_selected_by_its_domain(): void
    {
        config(['database.default' => 'mysql']);

        $this->get('http://desa-contoh.example.test/')
            ->assertOk()
            ->assertSee('Desa Contoh')
            ->assertSee('nextsid_desa_contoh')
            ->assertSee('href="/admin/login"', false);

        $response = $this->get('http://desa-kedua.example.test/');
        $response
            ->assertOk()
            ->assertSee('Desa Kedua')
            ->assertSee('nextsid_desa_kedua')
            ->assertSee('href="/"', false)
            ->assertSee('href="/admin/login"', false)
            ->assertDontSee('nextsid.example.test', false);

        $this->assertSame('nextsid_desa_kedua', config('database.connections.mysql.database'));
    }

    public function test_an_unmapped_domain_is_not_found(): void
    {
        $this->get('http://unknown.example/')
            ->assertNotFound();
    }

    public function test_each_village_uses_its_own_database_configuration(): void
    {
        config(['database.default' => 'mysql']);

        $this->get('/desa-kedua')
            ->assertOk()
            ->assertSee('Desa Kedua')
            ->assertSee('nextsid_desa_kedua');

        $this->assertSame('nextsid_desa_kedua', config('database.connections.mysql.database'));
        $this->assertSame('nextsid-desa-kedua-session', config('session.cookie'));
    }

    public function test_separate_domains_receive_distinct_session_cookie_names(): void
    {
        $this->get('http://nextsid.example.test/')
            ->assertCookie('nextsid-desa-contoh-session');

        $this->get('http://desa-kedua.example.test/')
            ->assertCookie('nextsid-desa-kedua-session');
    }

    public function test_each_village_manifest_starts_at_its_own_slug(): void
    {
        $this->get('/pwa/desa-kedua/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('start_url', '/desa-kedua')
            ->assertJsonPath('name', 'Desa Kedua');
    }

    public function test_a_domain_manifest_starts_at_its_root(): void
    {
        $this->get('http://desa-kedua.example.test/pwa/desa-kedua/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('start_url', '/')
            ->assertJsonPath('scope', '/');
    }

    public function test_admin_login_uses_the_active_village_domain_or_slug_path(): void
    {
        $this->get('http://desa-contoh.example.test/admin/login')
            ->assertOk()
            ->assertSee('Desa Contoh')
            ->assertSee('action="/admin/login"', false);

        $this->get('http://desa-kedua.example.test/admin/login')
            ->assertOk()
            ->assertSee('Desa Kedua')
            ->assertSee('action="/admin/login"', false);

        $this->get('http://nextsid.example.test/desa-kedua/admin/login')
            ->assertOk()
            ->assertSee('Desa Kedua')
            ->assertSee('action="/desa-kedua/admin/login"', false);
    }

    public function test_an_unconfigured_village_is_not_found(): void
    {
        $this->get('/desa-tidak-terdaftar')->assertNotFound();
    }
}
