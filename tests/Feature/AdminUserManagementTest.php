<?php

namespace Tests\Feature;

use App\Models\Region;
use App\Models\Resident;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\VillageModule;
use App\Models\VillageOfficial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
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

    public function test_administrator_can_create_operator_accounts_and_cannot_remove_the_last_administrator(): void
    {
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $this->loginAs($administrator->email);

        $this->get('/admin/pengguna')
            ->assertOk()
            ->assertSee('Pengguna desa');
        $this->post('/admin/pengguna', [
            'name' => 'Operator Desa',
            'email' => 'operator@example.test',
            'role' => 'operator',
            'user_group_id' => UserGroup::query()->where('slug', 'operator')->value('id'),
            'password' => 'Operator#2026!Secure',
            'password_confirmation' => 'Operator#2026!Secure',
            'is_active' => '1',
        ])->assertRedirect('/admin/pengguna');

        $operator = User::query()->where('email', 'operator@example.test')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'id' => $operator->id,
            'role' => 'operator',
            'is_admin' => false,
            'is_active' => true,
        ]);

        $this->from('/admin/pengguna/'.$administrator->id.'/edit')
            ->put('/admin/pengguna/'.$administrator->id, [
                'name' => $administrator->name,
                'email' => $administrator->email,
                'role' => 'operator',
                'user_group_id' => UserGroup::query()->where('slug', 'operator')->value('id'),
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/pengguna/'.$administrator->id.'/edit');

        $this->assertDatabaseHas('users', [
            'id' => $administrator->id,
            'is_admin' => true,
        ]);
    }

    public function test_operator_account_can_be_linked_to_an_active_village_official_for_attendance(): void
    {
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $official = VillageOfficial::query()->create([
            'position' => 'Sekretaris Desa',
            'name' => 'Siti Aminah',
            'nik' => '3200000000000011',
            'is_active' => true,
        ]);
        $this->loginAs($administrator->email);

        $this->get('/admin/pengguna/create')
            ->assertOk()
            ->assertSee('Tautkan dengan perangkat desa')
            ->assertSee('Diperlukan agar akun dapat masuk ke absensi perangkat desa.');

        $this->post('/admin/pengguna', [
            'name' => 'Akun Siti',
            'email' => 'siti@example.test',
            'role' => 'operator',
            'user_group_id' => UserGroup::query()->where('slug', 'operator')->value('id'),
            'village_official_id' => $official->id,
            'password' => 'Operator#2026!Secure',
            'password_confirmation' => 'Operator#2026!Secure',
            'is_active' => '1',
        ])->assertRedirect('/admin/pengguna');

        $this->assertDatabaseHas('users', [
            'email' => 'siti@example.test',
            'village_official_id' => $official->id,
        ]);
    }

    public function test_operator_can_access_operational_modules_but_not_user_or_identity_management(): void
    {
        User::factory()->create([
            'email' => 'operator@example.test',
            'password' => 'Operator#2026!Secure',
            'role' => 'operator',
            'is_admin' => false,
            'is_active' => true,
        ]);
        $this->loginAs('operator@example.test', 'Operator#2026!Secure');

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('href="/admin/pengguna"', false)
            ->assertDontSee('href="/admin/identitas-desa"', false);
        $this->get('/admin/pemerintahan-desa')->assertOk();
        $this->get('/admin/pengguna')->assertForbidden();
        $this->get('/admin/identitas-desa')->assertForbidden();
    }

    public function test_administrator_can_manage_custom_user_groups_and_protect_system_groups(): void
    {
        $administrator = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
            'role' => 'administrator',
        ]);
        $this->loginAs($administrator->email);

        $this->get('/admin/pengaturan-grup')
            ->assertOk()
            ->assertSee('Administrator')
            ->assertSee('Kontributor');

        $this->post('/admin/pengaturan-grup', [
            'name' => 'Staf Survei',
            'description' => 'Kelola data survei dan kependudukan.',
            'is_active' => '1',
            'permissions_view' => ['kependudukan' => '1', 'dashboard' => '1'],
            'permissions_create' => ['kependudukan' => '1'],
            'permissions_update' => ['kependudukan' => '1'],
            'permissions_delete' => [],
        ])->assertRedirect('/admin/pengaturan-grup');

        $group = UserGroup::query()->where('slug', 'staf-survei')->firstOrFail();
        $this->assertDatabaseHas('user_group_permissions', [
            'user_group_id' => $group->id,
            'module_key' => 'kependudukan',
            'permissions' => 7,
        ]);

        $this->put('/admin/pengaturan-grup/'.$group->id, [
            'name' => 'Staf Lapangan',
            'description' => 'Hak akses lapangan.',
            'is_active' => '1',
            'permissions_view' => ['kependudukan' => '1', 'dashboard' => '1'],
            'permissions_create' => [],
            'permissions_update' => [],
            'permissions_delete' => [],
        ])->assertRedirect('/admin/pengaturan-grup');

        $this->assertDatabaseHas('user_group_permissions', [
            'user_group_id' => $group->id,
            'module_key' => 'kependudukan',
            'permissions' => 1,
        ]);

        $this->delete('/admin/pengaturan-grup/'.$group->id)
            ->assertRedirect('/admin/pengaturan-grup');
        $this->assertDatabaseMissing('user_groups', ['id' => $group->id]);

        $administratorGroup = UserGroup::query()->where('slug', 'administrator')->firstOrFail();
        $this->delete('/admin/pengaturan-grup/'.$administratorGroup->id)
            ->assertRedirect('/admin/pengaturan-grup');
        $this->assertDatabaseHas('user_groups', ['id' => $administratorGroup->id]);
    }

    public function test_inactive_operator_cannot_sign_in(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.test',
            'password' => 'Operator#2026!Secure',
            'role' => 'operator',
            'is_active' => false,
        ]);

        $this->postWithCaptcha('/admin/login', [
            'email' => 'inactive@example.test',
            'password' => 'Operator#2026!Secure',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_preview_group_is_read_only_and_hides_sensitive_dashboard_and_public_data(): void
    {
        $previewGroup = UserGroup::query()->where('slug', 'preview')->firstOrFail();
        $previewGroup->permissions()->updateOrCreate(
            ['module_key' => 'kependudukan'],
            ['permissions' => 15],
        );
        $previewGroup->permissions()->updateOrCreate(
            ['module_key' => 'keuangan'],
            ['permissions' => 15],
        );
        $previewGroup->permissions()->updateOrCreate(
            ['module_key' => 'admin-web'],
            ['permissions' => 15],
        );
        $preview = User::factory()->create([
            'email' => 'preview@example.test',
            'password' => 'Preview#2026!Secure',
            'role' => 'operator',
            'is_admin' => false,
            'user_group_id' => $previewGroup->id,
        ]);
        $this->loginAs($preview->email, 'Preview#2026!Secure');

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Preview · hanya lihat')
            ->assertDontSee('Penduduk aktif')
            ->assertDontSee('Perlu ditindaklanjuti');
        $this->get('/admin/admin-web/artikel')->assertOk();
        $this->get('/admin/admin-web/artikel/create')->assertForbidden();
        $this->post('/admin/admin-web/artikel', [])->assertForbidden();
        $this->get('/admin/admin-web/komentar')->assertForbidden();
        $this->get('/admin/admin-web/pengunjung')->assertForbidden();
        $this->get('/admin/penduduk')->assertForbidden();
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Transparansi Anggaran')
            ->assertDontSee('Ringkasan data desa')
            ->assertDontSee('SMART INSIGHT');
    }

    public function test_finance_group_can_read_finance_only_and_cannot_open_mutating_finance_pages(): void
    {
        $finance = User::factory()->create([
            'email' => 'finance@example.test',
            'password' => 'Finance#2026!Secure',
            'role' => 'operator',
            'is_admin' => false,
            'user_group_id' => UserGroup::query()->where('slug', 'keuangan')->value('id'),
        ]);
        $this->loginAs($finance->email, 'Finance#2026!Secure');

        $this->get('/admin')->assertOk()->assertDontSee('Penduduk aktif');
        $this->get('/admin/apbdes')->assertOk();
        $this->get('/admin/keuangan/laporan')->assertOk();
        $this->get('/admin/keuangan/input')->assertForbidden();
        $this->get('/admin/penduduk')->assertForbidden();
        $this->get('/admin/admin-web/artikel')->assertForbidden();

        VillageModule::query()->whereKey('keuangan')->update(['is_enabled' => false]);
        $this->get('/admin/apbdes')->assertNotFound();
    }

    public function test_dusun_head_is_limited_to_residents_in_the_assigned_dusun(): void
    {
        [$dusun, $assignedRt] = $this->createDusunWithRt('Melati', '001');
        [, $otherRt] = $this->createDusunWithRt('Kenanga', '002');
        $official = VillageOfficial::query()->create([
            'position' => 'Kepala Dusun Melati',
            'name' => 'Kepala Dusun Melati',
            'is_active' => true,
        ]);
        $headman = User::factory()->create([
            'email' => 'kadus@example.test',
            'password' => 'Kadus#2026!Secure',
            'role' => 'operator',
            'is_admin' => false,
            'user_group_id' => UserGroup::query()->where('slug', 'kepala-dusun')->value('id'),
            'village_official_id' => $official->id,
            'dusun_region_id' => $dusun->id,
        ]);
        $inScope = Resident::query()->create([
            'nik' => '1111111111111111',
            'name' => 'Warga Melati',
            'gender' => 'L',
            'status' => 'active',
            'region_id' => $assignedRt->id,
        ]);
        $outsideScope = Resident::query()->create([
            'nik' => '2222222222222222',
            'name' => 'Warga Kenanga',
            'gender' => 'P',
            'status' => 'active',
            'region_id' => $otherRt->id,
        ]);
        $this->loginAs($headman->email, 'Kadus#2026!Secure');

        $this->get('/admin/penduduk')
            ->assertOk()
            ->assertSee('Warga Melati')
            ->assertDontSee('Warga Kenanga')
            ->assertDontSee('2222222222222222');
        $this->get('/admin/penduduk/'.$inScope->id.'/edit')->assertOk();
        $this->get('/admin/penduduk/'.$outsideScope->id.'/edit')->assertNotFound();
        $this->get('/admin/keluarga')->assertForbidden();
        $this->get('/admin/penduduk/ekspor')->assertForbidden();
    }

    public function test_dusun_head_cannot_assign_a_resident_to_another_dusun(): void
    {
        [$dusun, $assignedRt] = $this->createDusunWithRt('Melati', '001');
        [, $otherRt] = $this->createDusunWithRt('Kenanga', '002');
        $official = VillageOfficial::query()->create([
            'position' => 'Kepala Lingkungan 1',
            'name' => 'Kepala Lingkungan',
            'is_active' => true,
        ]);
        $headman = User::factory()->create([
            'email' => 'kaling@example.test',
            'password' => 'Kaling#2026!Secure',
            'role' => 'operator',
            'is_admin' => false,
            'user_group_id' => UserGroup::query()->where('slug', 'kepala-dusun')->value('id'),
            'village_official_id' => $official->id,
            'dusun_region_id' => $dusun->id,
        ]);
        $this->loginAs($headman->email, 'Kaling#2026!Secure');

        $this->from('/admin/penduduk/create')
            ->post('/admin/penduduk', [
                'nik' => '3333333333333333',
                'name' => 'Warga Luar Dusun',
                'gender' => 'L',
                'status' => 'active',
                'region_id' => $otherRt->id,
            ])
            ->assertRedirect('/admin/penduduk/create');

        $this->assertDatabaseMissing('residents', ['nik' => '3333333333333333']);
        $this->assertDatabaseHas('regions', ['id' => $assignedRt->id]);
    }

    private function createDusunWithRt(string $name, string $rtName): array
    {
        $dusun = Region::query()->create(['name' => $name, 'type' => 'dusun']);
        $rw = Region::query()->create(['name' => '001', 'type' => 'rw', 'parent_id' => $dusun->id]);
        $rt = Region::query()->create(['name' => $rtName, 'type' => 'rt', 'parent_id' => $rw->id]);

        return [$dusun, $rt];
    }

    private function loginAs(string $email, string $password = 'correct horse battery staple'): void
    {
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $email,
            'password' => $password,
        ])->assertRedirect('/admin');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === 'nextsid-desa-contoh-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}
