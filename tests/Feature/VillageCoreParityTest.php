<?php

namespace Tests\Feature;

use App\Models\InstitutionCategory;
use App\Models\User;
use App\Models\VillageRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VillageCoreParityTest extends TestCase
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

    public function test_administrator_can_manage_core_population_organizations_and_database(): void
    {
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $this->loginAs($administrator->email);

        $this->get('/admin/lembaga-desa')
            ->assertOk()
            ->assertSee('Lembaga desa');

        $category = InstitutionCategory::query()->firstOrFail();
        $this->post('/admin/lembaga-desa', [
            'category_id' => $category->id,
            'name' => 'Karang Taruna',
            'leader_name' => 'Budi',
            'phone' => '081234567890',
            'address' => 'Desa Test',
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('institutions', ['name' => 'Karang Taruna', 'leader_name' => 'Budi']);

        $this->get('/admin/kelompok')
            ->assertOk()
            ->assertSee('Kelompok penduduk');
        $this->get('/admin/data-suplemen')
            ->assertOk()
            ->assertSee('Data suplemen');
        $this->get('/admin/database')
            ->assertOk()
            ->assertSee('Database desa');
    }

    public function test_population_statistics_and_letter_admin_records_are_available(): void
    {
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $this->loginAs($administrator->email);

        $this->get('/admin/statistik-kependudukan')
            ->assertOk()
            ->assertSee('Statistik kependudukan');
        $this->get('/admin/log-penduduk')
            ->assertOk()
            ->assertSee('Log penduduk');
        $this->get('/admin/klasifikasi-surat')
            ->assertOk()
            ->assertSee('Klasifikasi surat');

        $this->post('/admin/klasifikasi-surat', [
            'code' => '470',
            'title' => 'Surat Keterangan',
            'description' => 'Klasifikasi surat desa.',
            'record_date' => '2026-11-27',
            'sort_order' => '10',
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('village_records', [
            'record_type' => 'letter-classification',
            'code' => '470',
            'title' => 'Surat Keterangan',
        ]);

        foreach ([
            '/admin/apbdes',
            '/admin/pengaduan',
            '/admin/dtks',
            '/admin/buku-ekspedisi',
            '/admin/hubung-warga/kirim-pesan',
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_development_projects_can_be_managed_and_render_on_public_pages(): void
    {
        Storage::fake('public');

        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $this->loginAs($administrator->email);

        $this->get('/admin/bumindes-kegiatan-pembangunan')
            ->assertOk()
            ->assertSee('Tambah kegiatan pembangunan');
        $this->get('/admin/bumindes-kegiatan-pembangunan/create')
            ->assertOk()
            ->assertSee('Sumber dana')
            ->assertSee('dokumentasi progres');

        $this->get('/')
            ->assertOk()
            ->assertSee('Data pembangunan belum tersedia.');
        $this->get('/pembangunan')
            ->assertOk()
            ->assertSee('Data pembangunan belum tersedia.');

        $this->post('/admin/bumindes-kegiatan-pembangunan', [
            'title' => 'Pembangunan Jalan Dusun',
            'tahun_anggaran' => '2026',
            'keterangan' => 'Peningkatan jalan lingkungan.',
            'sumber_dana' => ['Pendapatan Transfer (Dana Desa)'],
            'lokasi' => 'Dusun Mekar',
            'lat' => '-6.2',
            'lng' => '106.8',
            'volume' => '120 meter',
            'anggaran' => '45000000',
            'perubahan_anggaran' => '0',
            'sumber_biaya_pemerintah' => '45000000',
            'sumber_biaya_provinsi' => '0',
            'sumber_biaya_kab_kota' => '0',
            'sumber_biaya_swadaya' => '0',
            'realisasi_anggaran' => '22000000',
            'silpa' => '0',
            'pelaksana_kegiatan' => 'Tim Pelaksana Kegiatan',
            'manfaat' => 'Mempermudah akses warga.',
            'waktu' => '30',
            'satuan_waktu' => '1',
            'sifat_proyek' => 'BARU',
            'foto' => UploadedFile::fake()->image('jalan.jpg'),
            'new_documentations' => [
                [
                    'gambar' => UploadedFile::fake()->image('progres.jpg'),
                    'persentase' => '50',
                    'keterangan' => 'Progres pembangunan 50 persen.',
                ],
            ],
            'sort_order' => '1',
            'is_active' => '1',
        ])->assertRedirect('/admin/bumindes-kegiatan-pembangunan');

        $project = VillageRecord::query()
            ->where('record_type', 'development-activity')
            ->firstOrFail();
        $this->assertSame(2026, $project->metadata['tahun_anggaran']);
        $this->assertSame(45000000, $project->metadata['sumber_biaya_jumlah']);
        $this->assertSame(50, $project->metadata['dokumentasi'][0]['persentase']);
        Storage::disk('public')->assertExists($project->metadata['foto']);
        Storage::disk('public')->assertExists($project->metadata['dokumentasi'][0]['gambar']);

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('Pembangunan Jalan Dusun', $home);
        $this->assertLessThan(
            strpos($home, 'id="pembangunan-heading"'),
            strpos($home, 'id="aparatur-heading"'),
        );
        $this->assertLessThan(
            strpos($home, 'id="lapak-heading"'),
            strpos($home, 'id="pembangunan-heading"'),
        );
        $this->get('/pembangunan')
            ->assertOk()
            ->assertSee('Pembangunan Jalan Dusun')
            ->assertSee('Dusun Mekar')
            ->assertSee('120 meter')
            ->assertSee('Rp 45.000.000');

        $this->get('/admin/bumindes-kegiatan-pembangunan/'.$project->id.'/edit')
            ->assertOk()
            ->assertSee('Pembangunan Jalan Dusun');
    }

    public function test_operator_cannot_open_database_management(): void
    {
        $operator = User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'Operator#2026!Secure',
            'role' => 'operator',
            'is_admin' => false,
            'is_active' => true,
        ]);
        $this->loginAs($operator->email, 'Operator#2026!Secure');

        $this->get('/admin/database')->assertForbidden();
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
