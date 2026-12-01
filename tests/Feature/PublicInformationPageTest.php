<?php

namespace Tests\Feature;

use App\Models\WebMenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicInformationPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
    }

    public function test_all_internal_quick_shortcut_destinations_render_without_not_found_responses(): void
    {
        $paths = collect(config('public-superapp'))
            ->pluck('href')
            ->map(fn (string $href): ?string => parse_url($href, PHP_URL_PATH))
            ->filter()
            ->unique()
            ->values();

        foreach ($paths as $path) {
            $this->followingRedirects()->get($path)->assertOk();
        }
    }

    public function test_blood_type_placeholder_protects_sensitive_data(): void
    {
        $this->get('/data-statistik/golongan-darah')
            ->assertOk()
            ->assertSee('Data golongan darah warga belum dipublikasikan.')
            ->assertSee('Informasi kesehatan pribadi tidak ditampilkan pada halaman publik.');
    }

    public function test_public_profile_and_contact_pages_render_and_government_link_reaches_officials_section(): void
    {
        $this->get('/profil-desa')
            ->assertOk()
            ->assertSee('Profil Desa')
            ->assertSee('Desa Contoh');

        $this->get('/lembaga')
            ->assertOk()
            ->assertSee('Informasi lembaga desa belum dipublikasikan');

        $this->get('/kontak')
            ->assertOk()
            ->assertSee('Kontak publik desa belum dicantumkan.');

        $this->get('/pemerintahan')
            ->assertRedirect('/#aparatur-heading');
    }

    public function test_heading_only_public_menu_item_is_not_linked_to_the_homepage(): void
    {
        WebMenuItem::query()->create([
            'title' => 'Profil Desa',
            'parent_id' => null,
            'link_type' => 'none',
            'url' => null,
            'open_new_tab' => false,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<span class="nav-link"><span class="nav-link-title">Profil Desa</span></span>', false)
            ->assertDontSee('<a class="nav-link" href="/"><span class="nav-link-title">Profil Desa</span></a>', false);
    }
}
