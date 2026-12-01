<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\PopulationLog;
use App\Models\Region;
use App\Models\Resident;
use App\Models\User;
use App\Models\VillageIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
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

    public function test_admin_pages_require_a_village_administrator(): void
    {
        $this->get('/admin')
            ->assertRedirect('/admin/login');
    }

    public function test_non_admin_accounts_cannot_sign_in(): void
    {
        User::factory()->create([
            'email' => 'staff@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => false,
        ]);

        $this->postWithCaptcha('/admin/login', [
            'email' => 'staff@example.test',
            'password' => 'correct horse battery staple',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_login_requires_a_correct_captcha_answer(): void
    {
        $this->postWithCaptcha('/admin/login', [
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
        ], correctAnswer: false)
            ->assertSessionHasErrors('captcha_answer');
    }

    public function test_admin_login_rejects_missing_captcha_fields(): void
    {
        $this->post('/admin/login', [
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
        ])->assertSessionHasErrors(['captcha_token', 'captcha_answer']);
    }

    public function test_admin_can_sign_in_to_its_village_dashboard(): void
    {
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);

        $this->loginAs('admin@example.test');

        $this->get('/admin')
            ->assertOk()
            ->assertSee('<title>Beranda · Desa Contoh</title>', false)
            ->assertSee('<img class="brand-logo" src="'.asset('branding/nextsid-badge.png').'" alt="">', false)
            ->assertSee('Beranda desa')
            ->assertSee('data-admin-font-size="decrease"', false)
            ->assertSee('data-admin-font-size="increase"', false)
            ->assertSee('data-admin-monochrome', false)
            ->assertSee('admin-notification-menu', false)
            ->assertSee('NextSID v'.config('app.version'))
            ->assertSee('Data Desa')
            ->assertSee('Pelayanan Warga')
            ->assertSee('Tata Kelola')
            ->assertSee('Website &amp; Informasi', false)
            ->assertSee('Pengaturan Sistem')
            ->assertSee('Info Desa')
            ->assertSee('Identitas Desa')
            ->assertDontSee('Lokasi Kantor Desa')
            ->assertDontSee('Peta Wilayah Desa')
            ->assertSee('Pemerintah Desa')
            ->assertSee('Kependudukan')
            ->assertSee('Data penduduk')
            ->assertSee('Data keluarga dan rumah tangga')
            ->assertSee('Wilayah Administratif')
            ->assertSee('Statistik kependudukan')
            ->assertSee('Layanan Surat')
            ->assertSee('Pengguna')
            ->assertSee('Pengaturan surat')
            ->assertSee('Buku Administrasi Desa')
            ->assertSee('Pembangunan')
            ->assertSee('Lapak')
            ->assertSee('Kotak pesan')
            ->assertSee('Pengaduan')
            ->assertSee('DTKS')
            ->assertSee('data-admin-sidebar-toggle', false)
            ->assertSee('Kelompok umur')
            ->assertSee('Aktivitas penduduk');
    }

    public function test_session_cookie_honors_the_secure_cookie_setting(): void
    {
        config(['session.secure' => true]);
        $admin = User::factory()->create([
            'email' => 'secure-admin@example.test',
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
        $this->assertTrue($sessionCookie->isSecure());
    }

    public function test_dashboard_brand_and_title_follow_tenant_identity(): void
    {
        Storage::fake('public');
        $logoPath = UploadedFile::fake()
            ->image('logo-desa.png', 256, 256)
            ->storePublicly('village-identities/desa-contoh', 'public');

        VillageIdentity::query()->create([
            'village_name' => 'Desa Identitas',
            'logo_path' => $logoPath,
        ]);
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $this->loginAs('admin@example.test');

        $this->get('/admin')
            ->assertOk()
            ->assertSee('<title>Beranda · Desa Identitas</title>', false)
            ->assertSee('<img class="brand-logo" src="'.asset('storage/'.$logoPath).'" alt="">', false);
    }

    public function test_dashboard_widgets_reflect_population_and_recent_changes(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $this->loginAs($admin->email);

        $child = Resident::create([
            'nik' => '1234567890123456',
            'name' => 'Anak Dashboard',
            'gender' => 'L',
            'birth_date' => now()->subYears(10)->toDateString(),
            'status' => 'active',
        ]);
        PopulationLog::create([
            'resident_id' => $child->id,
            'action' => 'create',
            'description' => 'Menambahkan data penduduk.',
            'performed_by' => $admin->email,
        ]);
        Resident::create([
            'nik' => '1234567890123457',
            'name' => 'Warga Tanpa Tanggal Lahir',
            'gender' => 'P',
            'status' => 'inactive',
        ]);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Penduduk aktif')
            ->assertSee('Nonaktif 1')
            ->assertSee('Anak (0–17)')
            ->assertSee('Tanggal lahir belum diisi')
            ->assertSee('Anak Dashboard')
            ->assertSee('Dusun');
    }

    public function test_admin_can_create_and_update_resident_records(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->post('/admin/penduduk', [
            'nik' => '1234567890123456',
            'kk_number' => '6543210987654321',
            'name' => 'Siti Aminah',
            'gender' => 'P',
            'birth_date' => '1990-04-15',
            'address' => 'Dusun Tengah',
            'dusun' => 'Tengah',
            'rt' => '001',
            'rw' => '002',
            'status' => 'active',
        ])->assertRedirect('/admin/penduduk');

        $resident = Resident::query()->firstOrFail();

        $this->put('/admin/penduduk/'.$resident->id, [
            'nik' => $resident->nik,
            'kk_number' => $resident->kk_number,
            'name' => 'Siti Aminah Updated',
            'gender' => 'P',
            'birth_date' => '1990-04-15',
            'address' => 'Dusun Tengah',
            'dusun' => 'Tengah',
            'rt' => '001',
            'rw' => '002',
            'status' => 'active',
        ])->assertRedirect('/admin/penduduk');

        $this->assertDatabaseHas('residents', [
            'id' => $resident->id,
            'name' => 'Siti Aminah Updated',
        ]);
    }

    public function test_resident_region_is_selected_from_the_administrative_hierarchy(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);
        $dusun = Region::create(['name' => 'Mekarjaya', 'type' => 'dusun']);
        $rw = Region::create(['name' => '007', 'type' => 'rw', 'parent_id' => $dusun->id]);
        $rt = Region::create(['name' => '004', 'type' => 'rt', 'parent_id' => $rw->id]);

        $this->get('/admin/penduduk/create')
            ->assertOk()
            ->assertSee('Wilayah administratif (RT)')
            ->assertSee('Dusun Mekarjaya / RW 007 / RT 004');

        $this->post('/admin/penduduk', [
            'nik' => '1234567890123456',
            'name' => 'Warga Wilayah',
            'gender' => 'L',
            'region_id' => $rt->id,
            'dusun' => 'Dusun Salah',
            'rw' => '999',
            'rt' => '999',
            'status' => 'active',
        ])->assertRedirect('/admin/penduduk');

        $resident = Resident::query()->where('nik', '1234567890123456')->firstOrFail();
        $this->assertSame($rt->id, $resident->region_id);
        $this->assertSame('Mekarjaya', $resident->dusun);
        $this->assertSame('007', $resident->rw);
        $this->assertSame('004', $resident->rt);
    }

    public function test_admin_cannot_save_an_invalid_nik(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->from('/admin/penduduk/create')
            ->post('/admin/penduduk', [
                'nik' => '1234',
                'name' => 'Budi',
                'gender' => 'L',
                'status' => 'active',
            ])
            ->assertRedirect('/admin/penduduk/create');

        $this->assertDatabaseCount('residents', 0);
    }

    public function test_admin_navigation_marks_the_most_specific_current_menu_item_active(): void
    {
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $this->loginAs('admin@example.test');

        $this->get('/admin/surat/create')
            ->assertOk()
            ->assertSee('class="nav-link ps-4 active" href="/admin/surat/create"', false)
            ->assertSee('class="nav-link ps-4" href="/admin/surat"', false);
    }

    public function test_admin_can_open_the_local_qr_code_generator(): void
    {
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $this->loginAs('admin@example.test');

        $this->get('/admin')
            ->assertOk()
            ->assertSee('QR Code')
            ->assertSee('/admin/qrcode');

        $this->get('/admin/qrcode')
            ->assertOk()
            ->assertSee('Buat QR Code')
            ->assertSee('Isi kode')
            ->assertSee('tidak dikirim ke server')
            ->assertSee('Unduh PNG')
            ->assertSee('Pemindaian kamera dan sisipan logo belum tersedia.');
    }

    public function test_admin_can_build_region_hierarchy_and_assign_family_members(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->post('/admin/wilayah', [
            'name' => 'Sukamaju Barat 2',
            'type' => 'dusun',
        ])->assertRedirect('/admin/wilayah');
        $dusun = Region::query()->where('type', 'dusun')->firstOrFail();

        $this->get('/admin/wilayah')
            ->assertOk()
            ->assertSee('Daftar Dusun')
            ->assertSee('Sukamaju Barat 2')
            ->assertSee('Kelola RW')
            ->assertSee('/admin/wilayah?level=rw&amp;parent='.$dusun->id, false);

        $rwFormUrl = '/admin/wilayah/create?type=rw&parent='.$dusun->id;
        $this->get($rwFormUrl)
            ->assertOk()
            ->assertSee('Dusun Sukamaju Barat 2')
            ->assertSee('name="type" value="rw"', false)
            ->assertSee('name="parent_id" value="'.$dusun->id.'"', false)
            ->assertSee('pattern="[0-9]{3,4}"', false);

        $this->from($rwFormUrl)
            ->post('/admin/wilayah', [
                'name' => '01',
                'type' => 'rw',
                'parent_id' => $dusun->id,
            ])
            ->assertRedirect($rwFormUrl);
        $this->assertDatabaseCount('regions', 1);

        $this->from('/admin/wilayah/create')
            ->post('/admin/wilayah', [
                'name' => 'SUKAMAJU BARAT 2',
                'type' => 'dusun',
            ])
            ->assertRedirect('/admin/wilayah/create');
        $this->assertDatabaseCount('regions', 1);

        $this->post('/admin/wilayah', [
            'name' => '001',
            'type' => 'rw',
            'parent_id' => $dusun->id,
        ])->assertRedirect('/admin/wilayah?level=rw&parent='.$dusun->id);
        $rw = Region::query()->where('type', 'rw')->firstOrFail();

        $rtFormUrl = '/admin/wilayah/create?type=rt&parent='.$rw->id;
        $this->get($rtFormUrl)
            ->assertOk()
            ->assertSee('Dusun Sukamaju Barat 2 / RW 001')
            ->assertSee('name="type" value="rt"', false)
            ->assertSee('name="parent_id" value="'.$rw->id.'"', false);

        $this->from('/admin/wilayah/create?type=rt&parent='.$dusun->id)
            ->post('/admin/wilayah', [
                'name' => '001',
                'type' => 'rt',
                'parent_id' => $dusun->id,
            ])
            ->assertRedirect('/admin/wilayah/create?type=rt&parent='.$dusun->id);
        $this->assertDatabaseCount('regions', 2);

        $this->post('/admin/wilayah', [
            'name' => '0001',
            'type' => 'rt',
            'parent_id' => $rw->id,
        ])->assertRedirect('/admin/wilayah?level=rt&parent='.$rw->id);
        $rt = Region::query()->where('type', 'rt')->firstOrFail();

        $this->get('/admin/wilayah?level=rw&parent='.$dusun->id)
            ->assertOk()
            ->assertSee('Daftar RW')
            ->assertSee('Kelola RT')
            ->assertSee('001');
        $this->get('/admin/wilayah?level=rt&parent='.$rw->id)
            ->assertOk()
            ->assertSee('Daftar RT')
            ->assertSee('Dusun Sukamaju Barat 2 / RW 001')
            ->assertSee('0001');
        $this->assertDatabaseCount('regions', 3);
        $this->get('/admin/wilayah')->assertOk()
            ->assertSee('Wilayah Administratif')
            ->assertSee('Sukamaju Barat 2')
            ->assertSee('buka Dusun untuk mengatur RW')
            ->assertSee('Penduduk');
        $this->get('/admin/wilayah/create')
            ->assertOk()
            ->assertSee('Nama Dusun')
            ->assertSee('name="type" value="dusun"', false)
            ->assertDontSee('data-region-type', false);

        $this->post('/admin/keluarga', [
            'kk_number' => '9876543210123456',
            'address' => 'Jalan Desa',
            'region_id' => $rt->id,
        ])->assertRedirect('/admin/keluarga');
        $family = Family::query()->firstOrFail();
        $this->get('/admin/keluarga/create')->assertOk()->assertSee('Informasi kartu keluarga');
        $this->get('/admin/penduduk/create')->assertOk()->assertSee('Hubungan dalam keluarga');

        $this->post('/admin/penduduk', [
            'nik' => '1234567890123456',
            'name' => 'Budi Santoso',
            'gender' => 'L',
            'family_kk_number' => $family->kk_number,
            'family_relationship' => 'kepala_keluarga',
            'status' => 'active',
        ])->assertRedirect('/admin/penduduk');

        $this->assertDatabaseHas('residents', [
            'family_id' => $family->id,
            'family_relationship' => 'kepala_keluarga',
            'kk_number' => $family->kk_number,
        ]);

        $this->from('/admin/penduduk/create')
            ->post('/admin/penduduk', [
                'nik' => '1234567890123457',
                'name' => 'Budi Kedua',
                'gender' => 'L',
                'family_kk_number' => $family->kk_number,
                'family_relationship' => 'kepala_keluarga',
                'status' => 'active',
            ])
            ->assertRedirect('/admin/penduduk/create');
        $this->assertDatabaseCount('residents', 1);

        $this->get('/admin/keluarga')
            ->assertOk()
            ->assertSee($family->kk_number)
            ->assertSee('Budi Santoso');
    }

    public function test_family_detail_lists_members_and_add_member_returns_to_family(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $family = Family::create([
            'kk_number' => '9876543210123456',
            'address' => 'Jalan Desa',
        ]);
        Resident::create([
            'nik' => '1234567890123456',
            'kk_number' => $family->kk_number,
            'name' => 'Budi Santoso',
            'gender' => 'L',
            'status' => 'active',
            'family_id' => $family->id,
            'family_relationship' => 'kepala_keluarga',
        ]);

        $this->get('/admin/keluarga/'.$family->id)
            ->assertOk()
            ->assertSee('Informasi kartu keluarga')
            ->assertSee('Daftar anggota keluarga')
            ->assertSee('Budi Santoso')
            ->assertSee('Kepala keluarga');

        $this->get('/admin/penduduk/create?family_kk_number='.$family->kk_number.'&return_to_family='.$family->id)
            ->assertOk()
            ->assertSee('value="'.$family->kk_number.'"', false)
            ->assertSee('name="return_to_family" value="'.$family->id.'"', false)
            ->assertSee('/admin/keluarga/'.$family->id);

        $this->post('/admin/penduduk', [
            'nik' => '1234567890123457',
            'name' => 'Siti Santoso',
            'gender' => 'P',
            'family_kk_number' => $family->kk_number,
            'family_relationship' => 'anak',
            'return_to_family' => $family->id,
            'status' => 'active',
        ])->assertRedirect('/admin/keluarga/'.$family->id);

        $this->assertDatabaseHas('residents', [
            'nik' => '1234567890123457',
            'family_id' => $family->id,
            'family_relationship' => 'anak',
        ]);
        $this->get('/admin/keluarga/'.$family->id)
            ->assertOk()
            ->assertSee('Siti Santoso')
            ->assertSee('2 anggota');

        $looseResident = Resident::create([
            'nik' => '1234567890123458',
            'name' => 'Rani Lepas',
            'gender' => 'P',
            'status' => 'active',
        ]);
        $this->get('/admin/keluarga/'.$family->id.'?resident_search=Rani')
            ->assertOk()
            ->assertSee($looseResident->nik)
            ->assertSee('Tambahkan ke KK');

        $this->post('/admin/keluarga/'.$family->id.'/anggota', [
            'resident_id' => $looseResident->id,
            'family_relationship' => 'anak',
        ])->assertRedirect('/admin/keluarga/'.$family->id);
        $this->assertDatabaseHas('residents', [
            'id' => $looseResident->id,
            'family_id' => $family->id,
            'family_relationship' => 'anak',
            'kk_number' => $family->kk_number,
        ]);
        $this->assertDatabaseHas('population_logs', [
            'resident_id' => $looseResident->id,
            'action' => 'update',
            'description' => 'Menautkan penduduk ke data keluarga.',
            'performed_by' => $admin->email,
        ]);

        $this->get('/admin/keluarga/'.$family->id.'?resident_search=Rani')
            ->assertOk()
            ->assertSee($looseResident->nik)
            ->assertSee('Tidak ada penduduk lepas yang cocok dengan pencarian.');
        $this->post('/admin/keluarga/'.$family->id.'/anggota', [
            'resident_id' => $looseResident->id,
            'family_relationship' => 'anak',
            'resident_search' => 'Rani',
        ])
            ->assertUnprocessable()
            ->assertSee('Penduduk ini sudah terhubung ke keluarga atau memiliki nomor KK.');

        $anotherLooseResident = Resident::create([
            'nik' => '1234567890123459',
            'name' => 'Bambang Lepas',
            'gender' => 'L',
            'status' => 'active',
        ]);
        $this->post('/admin/keluarga/'.$family->id.'/anggota', [
            'resident_id' => $anotherLooseResident->id,
            'family_relationship' => 'kepala_keluarga',
            'resident_search' => 'Bambang',
        ])
            ->assertUnprocessable()
            ->assertSee('Keluarga ini sudah memiliki kepala keluarga.');

        Resident::create([
            'nik' => '1234567890123460',
            'kk_number' => '1111111111111111',
            'name' => 'Dewi Punya KK',
            'gender' => 'P',
            'status' => 'active',
        ]);
        $this->get('/admin/keluarga/'.$family->id.'?resident_search=Dewi')
            ->assertOk()
            ->assertDontSee('Dewi Punya KK')
            ->assertSee('Tidak ada penduduk lepas yang cocok dengan pencarian.');
    }

    public function test_family_correction_detaches_member_without_deleting_biodata(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $family = Family::create(['kk_number' => '9876543210123456']);
        $head = Resident::create([
            'nik' => '1234567890123456',
            'kk_number' => $family->kk_number,
            'name' => 'Budi Kepala',
            'gender' => 'L',
            'status' => 'active',
            'family_id' => $family->id,
            'family_relationship' => 'kepala_keluarga',
        ]);
        $member = Resident::create([
            'nik' => '1234567890123457',
            'kk_number' => $family->kk_number,
            'name' => 'Siti Anggota',
            'gender' => 'P',
            'status' => 'active',
            'family_id' => $family->id,
            'family_relationship' => 'anak',
        ]);

        $this->get('/admin/keluarga/'.$family->id)
            ->assertOk()
            ->assertSee('/admin/keluarga/'.$family->id.'/anggota/'.$member->id, false)
            ->assertDontSee('/admin/keluarga/'.$family->id.'/anggota/'.$head->id, false);

        $this->delete('/admin/keluarga/'.$family->id.'/anggota/'.$member->id)
            ->assertRedirect('/admin/keluarga/'.$family->id);

        $this->assertDatabaseHas('residents', [
            'id' => $member->id,
            'family_id' => null,
            'family_relationship' => null,
            'kk_number' => null,
        ]);
        $this->assertDatabaseHas('population_logs', [
            'resident_id' => $member->id,
            'action' => 'update',
            'description' => 'Mengeluarkan penduduk dari data keluarga karena koreksi keanggotaan.',
            'performed_by' => $admin->email,
        ]);
        $this->assertDatabaseCount('residents', 2);

        $this->delete('/admin/keluarga/'.$family->id.'/anggota/'.$head->id)
            ->assertNotFound();
        $this->assertDatabaseHas('residents', [
            'id' => $head->id,
            'family_id' => $family->id,
            'family_relationship' => 'kepala_keluarga',
        ]);
    }

    public function test_admin_cannot_delete_regions_or_families_that_are_in_use(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $dusun = Region::create(['name' => 'Sukamaju', 'type' => 'dusun']);
        $rw = Region::create(['name' => '001', 'type' => 'rw', 'parent_id' => $dusun->id]);
        $rt = Region::create(['name' => '001', 'type' => 'rt', 'parent_id' => $rw->id]);
        $family = Family::create([
            'kk_number' => '9876543210123456',
            'region_id' => $rt->id,
        ]);
        Resident::create([
            'nik' => '1234567890123456',
            'name' => 'Budi Santoso',
            'gender' => 'L',
            'status' => 'active',
            'family_id' => $family->id,
            'family_relationship' => 'kepala_keluarga',
            'kk_number' => $family->kk_number,
        ]);

        $this->from('/admin/keluarga')->delete('/admin/keluarga/'.$family->id)
            ->assertRedirect('/admin/keluarga');
        $this->assertDatabaseHas('families', ['id' => $family->id]);

        $this->from('/admin/wilayah')->delete('/admin/wilayah/'.$rt->id)
            ->assertRedirect('/admin/wilayah');
        $this->assertDatabaseHas('regions', ['id' => $rt->id]);

        $residentOnlyDusun = Region::create(['name' => 'Karanganyar', 'type' => 'dusun']);
        $residentOnlyRw = Region::create(['name' => '002', 'type' => 'rw', 'parent_id' => $residentOnlyDusun->id]);
        $residentOnlyRt = Region::create(['name' => '003', 'type' => 'rt', 'parent_id' => $residentOnlyRw->id]);
        Resident::create([
            'nik' => '1234567890123457',
            'name' => 'Penduduk Wilayah',
            'gender' => 'P',
            'status' => 'active',
            'region_id' => $residentOnlyRt->id,
        ]);
        $this->from('/admin/wilayah')->delete('/admin/wilayah/'.$residentOnlyRt->id)
            ->assertRedirect('/admin/wilayah');
        $this->assertDatabaseHas('regions', ['id' => $residentOnlyRt->id]);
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
