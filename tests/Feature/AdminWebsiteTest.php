<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use App\Models\VillageIdentity;
use App\Models\VillageModule;
use App\Models\VillageOfficial;
use App\Models\VillageRecord;
use App\Models\WebArticle;
use App\Models\WebCategory;
use App\Models\WebComment;
use App\Models\WebDailyVisitor;
use App\Models\WebGalleryAlbum;
use App\Models\WebWidget;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminWebsiteTest extends TestCase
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

    public function test_admin_web_sidebar_follows_opensid_submenu_structure(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin')
            ->assertOk()
            ->assertSeeInOrder([
                'Admin Web',
                'href="/admin/admin-web/artikel"',
                'href="/admin/admin-web/widget"',
                'href="/admin/admin-web/menu"',
                'href="/admin/admin-web/komentar"',
                'href="/admin/admin-web/galeri"',
                'href="/admin/admin-web/media-sosial"',
                'href="/admin/admin-web/slider"',
                'href="/admin/admin-web/teks-berjalan"',
                'href="/admin/admin-web/pengunjung"',
                'href="/admin/admin-web/pengaturan"',
                'href="/admin/admin-web/kategori"',
                'href="/admin/admin-web/tema"',
                'Sinergi Program',
            ]);

        $analisis = collect(config('admin-navigation'))->firstWhere('label', 'Analisis');
        $this->assertNotContains('admin-web/pengaturan', collect($analisis['items'])->pluck('path')->all());
        $this->assertNotContains('admin-web/tema', collect($analisis['items'])->pluck('path')->all());
    }

    public function test_admin_navigation_groups_related_population_and_attendance_actions(): void
    {
        $paths = collect(config('admin-navigation'))
            ->flatMap(fn (array $group): array => collect($group['items'])->pluck('path')->all())
            ->filter()
            ->values();
        $this->assertCount($paths->unique()->count(), $paths);

        $population = collect(config('admin-navigation'))->firstWhere('label', 'Kependudukan');
        $populationPaths = collect($population['items'])->pluck('path');
        $this->assertContains('penduduk', $populationPaths);
        $this->assertContains('keluarga', $populationPaths);
        $this->assertContains('statistik-kependudukan', $populationPaths);
        $this->assertNotContains('penduduk/impor', $populationPaths);
        $this->assertNotContains('penduduk/ekspor', $populationPaths);
        $this->assertNotContains('rumah-tangga', $populationPaths);
        $this->assertNotContains('laporan-bulanan', $populationPaths);

        $attendance = collect(config('admin-navigation'))->firstWhere('label', 'Kehadiran');
        $attendancePaths = collect($attendance['items'])->pluck('path');
        $this->assertContains('kehadiran', $attendancePaths);
        $this->assertContains('jam-kerja', $attendancePaths);
        $this->assertNotContains('hari-libur', $attendancePaths);
        $this->assertNotContains('rekapitulasi-kehadiran', $attendancePaths);

        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Statistik kependudukan')
            ->assertDontSee('href="/admin/laporan-bulanan"', false);
        $this->get('/admin/penduduk')
            ->assertOk()
            ->assertSee('href="/admin/penduduk/impor"', false)
            ->assertSee('href="/admin/penduduk/ekspor"', false);
        $this->get('/admin/laporan-bulanan')
            ->assertOk()
            ->assertSee('Statistik kependudukan');
        $this->get('/admin/rekapitulasi-kehadiran')
            ->assertOk()
            ->assertSee('Rekapitulasi kehadiran');
    }

    public function test_dashboard_categories_include_each_permission_group_exactly_once(): void
    {
        $navigationGroups = collect(config('admin-navigation'))->pluck('label')->sort()->values();
        $categorizedGroups = collect(config('admin-navigation-categories'))->flatten()->sort()->values();

        $this->assertSame($navigationGroups->all(), $categorizedGroups->all());
        $this->assertSame($categorizedGroups->count(), $categorizedGroups->unique()->count());
    }

    public function test_lapak_products_link_residents_and_show_public_contact_and_opt_in_location(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $resident = Resident::query()->create([
            'nik' => '3200000000000011',
            'kk_number' => '3200000000000001',
            'name' => 'Warga Pelapak',
            'gender' => 'L',
            'status' => 'active',
            'dusun' => 'Mekar',
        ]);

        $this->get('/admin/lapak/produk/create')
            ->assertOk()
            ->assertSee('Hubungkan dengan data penduduk');
        $this->get('/admin/lapak/produk/penduduk/cari?q=Warga')
            ->assertOk()
            ->assertJsonPath('results.0.name', 'Warga Pelapak')
            ->assertJsonMissingPath('results.0.nik');

        $this->post('/admin/lapak/produk', [
            'title' => 'Keripik Singkong',
            'description' => 'Keripik buatan warga dengan rasa gurih.',
            'resident_id' => $resident->id,
            'category' => 'Makanan',
            'price' => '15000',
            'unit' => 'bungkus',
            'whatsapp' => '08123456789',
            'location' => 'Dusun Mekar',
            'latitude' => '-6.2',
            'longitude' => '106.8',
            'map_public' => '1',
            'publish_seller_name' => '1',
            'is_active' => '1',
        ])->assertRedirect('/admin/lapak/produk');

        $product = VillageRecord::query()->where('title', 'Keripik Singkong')->firstOrFail();
        $this->assertSame($resident->id, $product->resident_id);
        $this->assertTrue($resident->lapakProducts()->whereKey($product->id)->exists());

        $this->get('/')
            ->assertOk()
            ->assertSee('href="/lapak/'.$product->id.'"', false)
            ->assertSee('>Detail</a>', false)
            ->assertSee('>Chat</a>', false)
            ->assertSee('>Peta</a>', false)
            ->assertSee('Warga Pelapak');

        $this->get('/lapak?q=keripik&kategori=Makanan')
            ->assertOk()
            ->assertSee('Keripik Singkong')
            ->assertSee('Warga Pelapak');

        $this->get('/lapak/'.$product->id)
            ->assertOk()
            ->assertSee('Keripik buatan warga dengan rasa gurih.')
            ->assertSee('Warga Pelapak')
            ->assertSee('https://wa.me/628123456789?text=', false)
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=-6.2%2C106.8', false)
            ->assertDontSee('3200000000000011')
            ->assertDontSee('3200000000000001');

        $product->update(['metadata' => [...$product->metadata, 'map_public' => false]]);
        $this->get('/lapak/'.$product->id)
            ->assertOk()
            ->assertDontSee('Lihat lokasi di peta');

        VillageModule::query()->whereKey('lapak')->update(['is_enabled' => false]);
        $this->get('/lapak')->assertNotFound();
        $this->get('/lapak/'.$product->id)->assertNotFound();
    }

    public function test_homepage_shows_zero_apbdes_amounts_and_progress_bars_when_no_data_exists(): void
    {
        $year = now()->year;

        $this->get('/')
            ->assertOk()
            ->assertSee('APBDes '.$year.' Pelaksanaan')
            ->assertSee('APBDes '.$year.' Pendapatan')
            ->assertSee('APBDes '.$year.' Pembelanjaan')
            ->assertSee('aria-label="Realisasi Pendapatan '.$year.'"', false)
            ->assertSee('aria-valuenow="0"', false)
            ->assertSee('Realisasi</small><b>Rp 0</b>', false)
            ->assertSee('Anggaran</small><b>Rp 0</b>', false)
            ->assertSee('Data pendapatan belum tersedia.')
            ->assertSee('Data pembelanjaan belum tersedia.')
            ->assertSee('SMART INSIGHT')
            ->assertSee('Total penduduk aktif')
            ->assertSee('>0</strong>', false);
    }

    public function test_homepage_smart_insight_shows_population_breakdown_before_village_officials(): void
    {
        Resident::query()->create([
            'nik' => '3200000000000011',
            'name' => 'Penduduk Produktif',
            'gender' => 'L',
            'status' => 'active',
            'birth_date' => now()->subYears(40)->toDateString(),
        ]);
        Resident::query()->create([
            'nik' => '3200000000000012',
            'name' => 'Penduduk Lansia',
            'gender' => 'P',
            'status' => 'active',
            'birth_date' => now()->subYears(70)->toDateString(),
        ]);
        Resident::query()->create([
            'nik' => '3200000000000013',
            'name' => 'Penduduk Anak',
            'gender' => 'L',
            'status' => 'active',
            'birth_date' => now()->subYears(10)->toDateString(),
        ]);
        Resident::query()->create([
            'nik' => '3200000000000014',
            'name' => 'Data Belum Lengkap',
            'gender' => 'P',
            'status' => 'active',
        ]);
        Resident::query()->create([
            'nik' => '3200000000000015',
            'name' => 'Penduduk Tidak Aktif',
            'gender' => 'L',
            'status' => 'inactive',
            'birth_date' => now()->subYears(35)->toDateString(),
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Total penduduk aktif')
            ->assertSee('4')
            ->assertSee('25,0')
            ->assertSee('1 jiwa · 15–64 tahun')
            ->assertSee('1 jiwa · 65 tahun ke atas')
            ->assertSee('50,0 persen')
            ->assertSee('usia belum tercatat')
            ->assertSee('Ringkasan dihitung dari data penduduk aktif yang tersedia.');

        $content = $response->getContent();
        $insightPosition = strpos($content, 'id="smart-insight-heading"');
        $officialsPosition = strpos($content, 'id="aparatur-heading"');

        $this->assertNotFalse($insightPosition);
        $this->assertNotFalse($officialsPosition);
        $this->assertLessThan($officialsPosition, $insightPosition);
        $response->assertDontSee('Penduduk Produktif')
            ->assertDontSee('3200000000000011');
    }

    public function test_homepage_smart_insight_tabs_summarize_public_data_without_visitor_or_resident_identifiers(): void
    {
        $resident = Resident::query()->create([
            'nik' => '3200000000000021',
            'name' => 'Warga Pelapak Privat',
            'gender' => 'L',
            'status' => 'active',
        ]);
        VillageRecord::query()->create([
            'record_type' => 'lapak-product',
            'resident_id' => $resident->id,
            'title' => 'Kerajinan Desa',
            'metadata' => ['category' => 'Kerajinan'],
            'is_active' => true,
        ]);
        VillageRecord::query()->create([
            'record_type' => 'lapak-product',
            'title' => 'Makanan Warga',
            'metadata' => ['category' => 'Makanan'],
            'is_active' => true,
        ]);
        VillageRecord::query()->create([
            'record_type' => 'lapak-product',
            'title' => 'Produk Nonaktif',
            'metadata' => ['category' => 'Makanan'],
            'is_active' => false,
        ]);

        $category = WebCategory::query()->create([
            'name' => 'Berita Desa',
            'slug' => 'berita-desa',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        WebCategory::query()->create([
            'name' => 'Pengumuman',
            'slug' => 'pengumuman',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $article = WebArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Kegiatan Pembangunan Desa',
            'slug' => 'kegiatan-pembangunan-desa',
            'body' => 'Isi berita.',
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => now(),
            'comments_enabled' => true,
        ]);
        $article->view_count = 42;
        $article->save();
        WebComment::query()->create([
            'article_id' => $article->id,
            'author_name' => 'Pengomentar Privat',
            'body' => 'Komentar yang disetujui.',
            'status' => WebComment::STATUS_APPROVED,
        ]);
        WebComment::query()->create([
            'article_id' => $article->id,
            'author_name' => 'Komentar Menunggu',
            'body' => 'Komentar yang belum disetujui.',
            'status' => WebComment::STATUS_PENDING,
        ]);

        $today = now()->startOfDay();
        WebDailyVisitor::query()->create(['visit_date' => $today, 'visit_count' => 12]);
        WebDailyVisitor::query()->create(['visit_date' => $today->copy()->subDay(), 'visit_count' => 5]);
        WebDailyVisitor::query()->create(['visit_date' => $today->copy()->subDays(6), 'visit_count' => 3]);
        $this->assertSame(12, (int) WebDailyVisitor::query()->whereDate('visit_date', $today)->value('visit_count'));

        VillageIdentity::query()->create([
            'village_name' => 'Desa Insight',
            'village_code' => '3301010001',
            'bps_code' => '3301012001',
            'postal_code' => '53100',
            'district_name' => 'Kecamatan Insight',
            'district_code' => '330101',
            'regency_name' => 'Kabupaten Insight',
            'regency_code' => '3301',
            'province_name' => 'Jawa Tengah',
            'province_code' => '33',
        ]);
        VillageModule::query()->whereKey('layanan-mandiri')->update([
            'is_available' => true,
            'is_enabled' => true,
        ]);

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('Ringkasan Kependudukan')
            ->assertSee('Ringkasan Lapak Warga')
            ->assertSee('Ringkasan Pengunjung')
            ->assertSee('>13</strong>', false)
            ->assertSee('>5</strong>', false)
            ->assertSee('>21</strong>', false)
            ->assertSee('Ringkasan Berita / Artikel')
            ->assertSee('Ringkasan Informasi Desa')
            ->assertSee('Ringkasan Informasi Aplikasi')
            ->assertSee('Halaman Login')
            ->assertSee('Warga pelapak')
            ->assertSee('Artikel paling banyak dibaca')
            ->assertSee('Kegiatan Pembangunan Desa')
            ->assertSee('42')
            ->assertSee('Komentar disetujui')
            ->assertSee('Privasi pengunjung')
            ->assertSee('IP, browser, sistem operasi, URL perujuk, dan lokasi pengunjung tidak dikumpulkan')
            ->assertSee('Desa Insight')
            ->assertSee('3301010001')
            ->assertSee('NextSID UI')
            ->assertSee('Laravel')
            ->assertSee('Tabler UI')
            ->assertSee('href="/admin/login"', false)
            ->assertSee('href="/layanan-mandiri/masuk"', false)
            ->assertSee('href="/kehadiran"', false)
            ->assertSee('Absensi perangkat desa dari jaringan terdaftar.')
            ->assertDontSee('Warga Pelapak Privat')
            ->assertDontSee('3200000000000021')
            ->assertDontSee('Pengomentar Privat')
            ->assertDontSee('Komentar Menunggu');
    }

    public function test_homepage_smart_insight_survives_database_without_lapak_resident_link_migration(): void
    {
        Schema::table('village_records', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('resident_id');
        });

        $this->get('/')
            ->assertOk()
            ->assertSee('SMART INSIGHT')
            ->assertSee('Produk aktif')
            ->assertSee('Warga pelapak');
    }

    public function test_admin_can_manage_article_categories_and_protect_categories_in_use(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/admin-web/kategori')
            ->assertOk()
            ->assertSee('Kategori artikel');

        $this->post('/admin/admin-web/kategori', [
            'name' => 'Berita Desa',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect('/admin/admin-web/kategori');

        $parent = WebCategory::query()->where('slug', 'berita-desa')->firstOrFail();
        $this->get('/admin/admin-web/kategori/'.$parent->id.'/edit')
            ->assertOk()
            ->assertSee('Ubah kategori');
        $this->post('/admin/admin-web/kategori', [
            'name' => 'Kegiatan',
            'parent_id' => $parent->id,
            'sort_order' => 2,
            'is_active' => '1',
        ])->assertRedirect('/admin/admin-web/kategori');

        $child = WebCategory::query()->where('slug', 'kegiatan')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);
        $this->post('/admin/admin-web/kategori', [
            'name' => 'Rapat',
            'parent_id' => $child->id,
            'sort_order' => 3,
            'is_active' => '1',
        ])->assertRedirect('/admin/admin-web/kategori');
        $this->assertDatabaseHas('web_categories', [
            'slug' => 'rapat',
            'parent_id' => $child->id,
        ]);
        $this->get('/admin/admin-web/kategori')
            ->assertOk()
            ->assertSee('Berita Desa / Kegiatan / Rapat');
        $this->from('/admin/admin-web/kategori/'.$parent->id.'/edit')
            ->put('/admin/admin-web/kategori/'.$parent->id, [
                'name' => 'Berita Desa',
                'parent_id' => WebCategory::query()->where('slug', 'rapat')->value('id'),
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/admin-web/kategori/'.$parent->id.'/edit');
        $this->assertDatabaseHas('web_categories', [
            'id' => $parent->id,
            'parent_id' => null,
        ]);

        $this->from('/admin/admin-web/kategori')
            ->delete('/admin/admin-web/kategori/'.$parent->id)
            ->assertRedirect('/admin/admin-web/kategori');
        $this->assertDatabaseHas('web_categories', ['id' => $parent->id]);
    }

    public function test_article_titles_and_category_names_allow_punctuation(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->post('/admin/admin-web/kategori', [
            'name' => 'Berita & Informasi?!',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect('/admin/admin-web/kategori');

        $category = WebCategory::query()->where('name', 'Berita & Informasi?!')->firstOrFail();
        $this->assertSame('berita-informasi', $category->slug);

        $this->post('/admin/admin-web/artikel', [
            'title' => 'Apa kabar & informasi?!',
            'category_id' => $category->id,
            'body' => 'Isi artikel.',
            'status' => 'draft',
        ])->assertRedirect('/admin/admin-web/artikel/1/edit');

        $article = WebArticle::query()->firstOrFail();
        $this->assertSame('Apa kabar & informasi?!', $article->title);
        $this->assertSame('apa-kabar-informasi', $article->slug);
        $this->assertSame('<p>Isi artikel.</p>', $article->body);
    }

    public function test_homepage_shows_nine_shortcuts_and_places_more_in_the_tenth_slot(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(
            1,
            preg_match('/<section class="nextsid-superapp-grid"[\s\S]*?<\/section>/', $html, $matches),
        );
        $this->assertSame(10, substr_count($matches[0], 'class="nextsid-superapp-item"'));
        $this->assertStringContainsString('>Semua</strong>', $matches[0]);
    }

    public function test_public_language_selector_includes_indonesian_english_and_supported_local_languages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-google-translate="id"', false)
            ->assertSee('data-google-translate="en"', false)
            ->assertSee('data-google-translate="jw"', false)
            ->assertSee('data-google-translate="min"', false)
            ->assertSee('data-google-translate="su"', false)
            ->assertSee('data-translate-status role="status"', false);
    }

    public function test_admin_can_publish_articles_and_public_pages_exclude_drafts_and_future_articles(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $category = WebCategory::create([
            'name' => 'Berita',
            'slug' => 'berita',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/admin-web/artikel')
            ->assertOk()
            ->assertSee('Artikel website')
            ->assertSee('/admin/admin-web/artikel', false);

        $this->post('/admin/admin-web/artikel', [
            'title' => 'Berita Desa',
            'category_id' => $category->id,
            'excerpt' => 'Ringkasan berita desa.',
            'body' => '<p>Informasi <strong>penting</strong>.</p><script>alert("xss")</script><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">tautan</a>',
            'status' => 'draft',
            'comments_enabled' => '1',
        ])->assertRedirect('/admin/admin-web/artikel/1/edit');

        $draft = WebArticle::query()->firstOrFail();
        $this->assertStringContainsString('<strong>penting</strong>', $draft->body);
        $this->assertStringNotContainsString('<script', $draft->body);
        $this->assertStringNotContainsString('onerror', $draft->body);
        $this->assertStringNotContainsString('javascript:', $draft->body);
        $this->assertStringNotContainsString('<img', $draft->body);
        $this->get('/admin/admin-web/artikel/'.$draft->id.'/edit')
            ->assertOk()
            ->assertSee('Konten artikel')
            ->assertSee('data-article-editor', false)
            ->assertSee('data-editor-base-url="'.asset('build/editor42').'"', false);
        $this->get('/artikel')->assertOk()->assertDontSee('Berita Desa');

        $this->put('/admin/admin-web/artikel/'.$draft->id, [
            'title' => 'Berita Desa',
            'category_id' => $category->id,
            'excerpt' => 'Ringkasan berita desa.',
            'body' => '<p>Informasi <strong>penting</strong>.</p><script>alert("xss")</script><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">tautan</a>',
            'status' => 'published',
            'is_featured' => '1',
            'comments_enabled' => '1',
        ])->assertRedirect('/admin/admin-web/artikel/'.$draft->id.'/edit');

        $draft->refresh();
        $this->assertSame('berita-desa', $draft->slug);
        $this->assertNotNull($draft->published_at);
        $this->get('/artikel')
            ->assertOk()
            ->assertSee('Berita Desa')
            ->assertSee('Ringkasan berita desa.');
        $this->get('/')
            ->assertOk()
            ->assertSee('Berita dan artikel')
            ->assertSee('Berita Desa');
        $this->get('/artikel?kategori=berita')
            ->assertOk()
            ->assertSee('Berita Desa');
        $this->get('/artikel/berita-desa')
            ->assertOk()
            ->assertSee('<p>Informasi <strong>penting</strong>.</p>', false)
            ->assertSee('tautan')
            ->assertDontSee('<img src="x"', false)
            ->assertDontSee('onerror=', false)
            ->assertDontSee('javascript:', false);
        $this->assertDatabaseHas('web_articles', [
            'id' => $draft->id,
            'view_count' => 1,
        ]);

        $this->post('/admin/admin-web/artikel', [
            'title' => 'Berita Mendatang',
            'category_id' => $category->id,
            'body' => 'Belum boleh tampil.',
            'status' => 'published',
            'published_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/admin-web/artikel/2/edit');

        $this->get('/artikel')
            ->assertOk()
            ->assertDontSee('Berita Mendatang');

        $category->update(['is_active' => false]);
        $this->get('/admin/admin-web/artikel/'.$draft->id.'/edit')
            ->assertOk()
            ->assertSee('Berita (nonaktif)');
        $this->put('/admin/admin-web/artikel/'.$draft->id, [
            'title' => 'Berita Desa',
            'category_id' => $category->id,
            'excerpt' => 'Ringkasan berita desa.',
            'body' => 'Artikel tetap dapat disunting.',
            'status' => 'published',
        ])->assertRedirect('/admin/admin-web/artikel/'.$draft->id.'/edit');
        $this->get('/artikel')->assertOk()->assertDontSee('Berita Desa');
    }

    public function test_homepage_orders_village_widgets_and_paginates_recent_articles(): void
    {
        $category = WebCategory::create([
            'name' => 'Berita Desa',
            'slug' => 'berita-desa',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        for ($number = 1; $number <= 11; $number++) {
            WebArticle::create([
                'category_id' => $category->id,
                'title' => 'Berita '.$number,
                'slug' => 'berita-'.$number,
                'body' => 'Isi berita '.$number,
                'status' => WebArticle::STATUS_PUBLISHED,
                'published_at' => now()->subMinutes($number),
            ]);
        }

        VillageOfficial::create([
            'position' => 'Kepala Desa',
            'name' => 'Budi Santoso',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        VillageRecord::create([
            'record_type' => 'finance-apbdes',
            'code' => 'test-finance-2026',
            'title' => 'Pendapatan 2026',
            'metadata' => ['year' => 2026, 'category' => 'Pendapatan', 'budget' => 1000000, 'realization' => 500000],
            'record_date' => '2026-12-31',
            'is_active' => true,
        ]);
        VillageRecord::create([
            'record_type' => 'finance-apbdes',
            'code' => 'test-finance-spending-2026',
            'title' => 'Belanja 2026',
            'metadata' => ['year' => 2026, 'category' => 'Belanja', 'budget' => 600000, 'realization' => 300000],
            'record_date' => '2026-12-31',
            'is_active' => true,
        ]);
        for ($number = 1; $number <= 6; $number++) {
            VillageRecord::create([
                'record_type' => 'lapak-product',
                'code' => 'test-product-'.$number,
                'title' => 'Produk Warga '.$number,
                'description' => $number === 1 ? 'Deskripsi produk tidak ditampilkan di widget.' : null,
                'metadata' => [
                    'price' => 15000,
                    'unit' => 'pcs',
                    'category' => 'Makanan',
                    ...($number === 1 ? ['whatsapp' => '08123456789'] : []),
                ],
                'is_active' => true,
            ]);
        }

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('Berita Terbaru')
            ->assertSee('class="nextsid-section-icon"', false)
            ->assertSee('aria-label="Buka menu navigasi"', false)
            ->assertDontSee('<span>Menu</span>', false)
            ->assertSee('Cek produk lainnya')
            ->assertSee('href="/lapak"', false)
            ->assertSee('Produk Warga 1')
            ->assertSee('Produk Warga 5')
            ->assertDontSee('Produk Warga 6')
            ->assertSee('https://wa.me/628123456789?text=', false)
            ->assertDontSee('Deskripsi produk tidak ditampilkan di widget.')
            ->assertSee('Transparansi Anggaran')
            ->assertSee('APBDes 2026 Pelaksanaan')
            ->assertSee('APBDes 2026 Pendapatan')
            ->assertSee('APBDes 2026 Pembelanjaan')
            ->assertSee('data-finance-year-button="2026"', false)
            ->assertSee('data-finance-year-panel="2026"', false)
            ->assertSee('Rp 1.000.000')
            ->assertSee('Rp 600.000')
            ->assertSee('Berita 1')
            ->assertDontSee('Berita 11')
            ->assertSee('Kualitas Udara')
            ->assertDontSee('Menu Kategori')
            ->assertDontSee('Arsip Artikel')
            ->assertSee('data-official-track', false)
            ->assertSee('data-official-slide', false);

        $html = $response->getContent();
        $orderedHeadings = [
            'Berita Terbaru',
            'Aparatur Desa',
            'id="lapak-heading"',
            'Waktu Sholat',
            'Cuaca',
            'Kualitas Udara',
            'Transparansi Anggaran',
        ];
        $positions = array_map(fn (string $heading): int|false => strpos($html, $heading), $orderedHeadings);
        $this->assertNotContains(false, $positions);
        for ($index = 1; $index < count($positions); $index++) {
            $this->assertLessThan($positions[$index], $positions[$index - 1]);
        }
        $this->assertSame(2, substr_count($html, 'nextsid-news-feature-card'));
        $this->assertSame(8, substr_count($html, 'nextsid-news-small-card'));
        $this->assertSame(5, substr_count($html, '<article class="nextsid-market-card">'));

        $this->get('/?berita_page=2')
            ->assertOk()
            ->assertSee('Berita 11');
    }

    public function test_article_index_uses_the_same_sidebar_as_single_article_pages(): void
    {
        $category = WebCategory::create([
            'name' => 'Informasi',
            'slug' => 'informasi',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        WebArticle::create([
            'category_id' => $category->id,
            'title' => 'Informasi Warga',
            'slug' => 'informasi-warga',
            'body' => 'Isi artikel.',
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        WebArticle::create([
            'category_id' => $category->id,
            'title' => 'Informasi Desa Terkini',
            'slug' => 'informasi-desa-terkini',
            'body' => 'Berita terbaru desa.',
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Menu Kategori')
            ->assertDontSee('Arsip Artikel');
        $this->get('/artikel')
            ->assertOk()
            ->assertSeeInOrder([
                'Postingan populer',
                'Kategori & Topik',
                'Arsip Artikel',
            ]);
        $this->get('/artikel/informasi-warga')
            ->assertOk()
            ->assertSee('<aside class="col-lg-4" aria-label="Artikel populer, kategori, dan arsip">', false)
            ->assertSeeInOrder([
                'Postingan populer',
                'Kategori & Topik',
                'Arsip Artikel',
            ]);
    }

    public function test_article_index_and_single_pages_hide_general_information_widgets(): void
    {
        foreach ([
            'statistik',
            'aparatur_desa',
            'waktu_shalat',
            'cuaca',
        ] as $widgetKey) {
            WebWidget::query()->where('widget_key', $widgetKey)->update([
                'widget_type' => WebWidget::TYPE_CUSTOM,
                'content' => 'Widget yang hanya boleh tampil pada halaman non-detail.',
            ]);
        }

        $category = WebCategory::create([
            'name' => 'Informasi',
            'slug' => 'informasi',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        WebArticle::create([
            'category_id' => $category->id,
            'title' => 'Informasi Warga',
            'slug' => 'informasi-warga',
            'body' => 'Isi artikel.',
            'status' => WebArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $product = VillageRecord::create([
            'record_type' => 'lapak-product',
            'title' => 'Produk Warga',
            'metadata' => [],
            'is_active' => true,
        ]);
        WebGalleryAlbum::create([
            'title' => 'Album Tunggal',
            'slug' => 'album-tunggal',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->get('/artikel')
            ->assertOk()
            ->assertDontSee('Widget yang hanya boleh tampil pada halaman non-detail.')
            ->assertDontSee('Statistik')
            ->assertDontSee('Aparatur Desa')
            ->assertDontSee('Waktu Shalat')
            ->assertDontSee('Cuaca Desa');

        foreach (['/artikel/informasi-warga', '/lapak/'.$product->id, '/galeri/album-tunggal'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertDontSee('Statistik')
                ->assertDontSee('Aparatur Desa')
                ->assertDontSee('Waktu Shalat')
                ->assertDontSee('Cuaca Desa');
        }
    }

    public function test_article_index_uses_configured_default_and_supports_custom_page_sizes(): void
    {
        $category = WebCategory::create([
            'name' => 'Berita',
            'slug' => 'berita',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        for ($number = 1; $number <= 25; $number++) {
            WebArticle::create([
                'category_id' => $category->id,
                'title' => 'Berita '.$number,
                'slug' => 'berita-'.$number,
                'body' => 'Isi berita '.$number,
                'status' => WebArticle::STATUS_PUBLISHED,
                'published_at' => now()->subMinutes($number),
            ]);
        }

        $defaultPage = $this->get('/artikel')
            ->assertOk()
            ->assertSee('data-article-sidebar-tab', false)
            ->assertSee('8 artikel')
            ->assertSee('10 artikel')
            ->assertSee('20 artikel')
            ->assertSee('100 artikel')
            ->assertSee('Navigasi halaman artikel');
        $this->assertSame(8, substr_count($defaultPage->getContent(), 'class="nextsid-news-small-card"'));

        $twentyPerPage = $this->get('/artikel?per_page=20')
            ->assertOk()
            ->assertSee('value="20" selected', false);
        $this->assertSame(20, substr_count($twentyPerPage->getContent(), 'class="nextsid-news-small-card"'));

        $secondPage = $this->get('/artikel?per_page=20&page=2')
            ->assertOk()
            ->assertSee('value="20" selected', false)
            ->assertSee('Berita 25');
        $this->assertSame(5, substr_count($secondPage->getContent(), 'class="nextsid-news-small-card"'));

        $allResults = $this->get('/artikel?per_page=100')->assertOk();
        $this->assertSame(25, substr_count($allResults->getContent(), 'class="nextsid-news-small-card"'));

        $this->get('/artikel?per_page=15')->assertSessionHasErrors('per_page');
    }

    public function test_apbdes_dashboard_can_select_year_and_admin_can_manage_standard_budget_groups(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/apbdes')
            ->assertOk()
            ->assertSee('Ringkasan APB Desa')
            ->assertSee('Pendapatan')
            ->assertSee('Tambah data APBDes');
        $this->get('/admin/apbdes/create')
            ->assertOk()
            ->assertSee('Tahun anggaran')
            ->assertSee('Pembiayaan');

        $this->post('/admin/apbdes', [
            'year' => 2026,
            'category' => 'Belanja',
            'budget' => 250000,
            'realization' => 100000,
            'description' => 'Belanja kegiatan desa',
            'is_active' => '1',
        ])->assertRedirect('/admin/apbdes');

        $record = VillageRecord::query()->where('record_type', 'finance-apbdes')->firstOrFail();
        $this->assertSame(2026, $record->metadata['year']);
        $this->assertSame('Belanja', $record->metadata['category']);
        $this->assertSame(250000, $record->metadata['budget']);
        $this->get('/admin/apbdes/'.$record->id.'/edit')
            ->assertOk()
            ->assertSee('Belanja kegiatan desa');

        $this->put('/admin/apbdes/'.$record->id, [
            'year' => 2026,
            'category' => 'Belanja',
            'budget' => 300000,
            'realization' => 125000,
            'description' => 'Revisi belanja',
            'is_active' => '1',
        ])->assertRedirect('/admin/apbdes');

        $this->assertSame(300000, $record->fresh()->metadata['budget']);
        $this->get('/')
            ->assertOk()
            ->assertSee('data-finance-year-button="2026"', false)
            ->assertSee('data-finance-year-panel="2026"', false)
            ->assertSee('Rp 300.000');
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
