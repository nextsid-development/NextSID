<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateVoterTest extends TestCase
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

    public function test_admin_sees_only_residents_matching_open_sid_voter_eligibility(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->createResident('1234567890123456', 'Usia Tujuh Belas', '2010-01-10', [
            'warganegara_id' => '1',
            'status_kawin' => '1',
            'pekerjaan_id' => '1',
        ]);
        $this->createResident('1234567890123457', 'Menikah Di Bawah Umur', '2010-06-15', [
            'warganegara_id' => '1',
            'status_kawin' => '2',
            'pekerjaan_id' => '1',
        ]);
        $this->createResident('1234567890123458', 'Belum Cukup Umur', '2010-06-15', [
            'warganegara_id' => '1',
            'status_kawin' => '1',
            'pekerjaan_id' => '1',
        ]);
        $this->createResident('1234567890123459', 'Warga Negara Asing', '1990-01-01', [
            'warganegara_id' => '2',
            'status_kawin' => '1',
            'pekerjaan_id' => '1',
        ]);
        $this->createResident('1234567890123460', 'Pekerjaan Dikecualikan', '1990-01-01', [
            'warganegara_id' => '1',
            'status_kawin' => '1',
            'pekerjaan_id' => '6',
        ]);
        $this->createResident('1234567890123461', 'Tidak Aktif', '1990-01-01', [
            'warganegara_id' => '1',
            'status_kawin' => '1',
            'pekerjaan_id' => '1',
        ], 'inactive');
        $this->createResident('1234567890123462', 'Data Acuan Tidak Lengkap', '1990-01-01', []);

        $this->loginAs($admin->email);

        $this->get('/admin/calon-pemilih?election_date=2027-01-10')
            ->assertOk()
            ->assertSee('Daftar calon pemilih')
            ->assertSee('Usia Tujuh Belas')
            ->assertSee('Menikah Di Bawah Umur')
            ->assertDontSee('Belum Cukup Umur')
            ->assertDontSee('Warga Negara Asing')
            ->assertDontSee('Pekerjaan Dikecualikan')
            ->assertDontSee('Tidak Aktif')
            ->assertDontSee('Data Acuan Tidak Lengkap');
    }

    public function test_candidate_voter_filters_by_gender_and_search(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->createResident('1234567890123456', 'Calon Laki-laki', '1990-01-01', [
            'warganegara_id' => '1',
            'status_kawin' => '1',
            'pekerjaan_id' => '1',
        ]);
        $this->createResident('1234567890123457', 'Calon Perempuan', '1990-01-01', [
            'warganegara_id' => '1',
            'status_kawin' => '1',
            'pekerjaan_id' => '1',
        ], 'active', 'P');

        $this->loginAs($admin->email);

        $this->get('/admin/calon-pemilih?election_date=2027-01-10&gender=P&search=Calon')
            ->assertOk()
            ->assertSee('Calon Perempuan')
            ->assertDontSee('Calon Laki-laki');
    }

    public function test_candidate_voter_requires_admin_authentication(): void
    {
        $this->get('/admin/calon-pemilih')
            ->assertRedirect('/admin/login');
    }

    public function test_candidate_voter_requires_valid_election_date(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $this->loginAs($admin->email);

        $this->withHeaders(['Accept' => 'application/json'])
            ->get('/admin/calon-pemilih?election_date=not-a-date')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('election_date');
    }

    /**
     * @param  array<string, string>  $openSidData
     */
    private function createResident(
        string $nik,
        string $name,
        string $birthDate,
        array $openSidData,
        string $status = 'active',
        string $gender = 'L',
    ): Resident {
        return Resident::create([
            'nik' => $nik,
            'name' => $name,
            'gender' => $gender,
            'birth_date' => $birthDate,
            'status' => $status,
            'opensid_data' => $openSidData,
        ]);
    }

    private function loginAs(string $email, string $redirect = '/admin'): void
    {
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect($redirect);
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'nextsid-desa-contoh-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}
