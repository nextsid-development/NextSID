<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PopulationRecapTest extends TestCase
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

    public function test_admin_can_view_population_recap_with_active_demographics_only(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        Resident::create([
            'nik' => '1234567890123456',
            'name' => 'Anak Laki-laki',
            'gender' => 'L',
            'birth_date' => now()->subYears(5)->toDateString(),
            'dusun' => 'Dusun A',
            'status' => 'active',
        ]);
        Resident::create([
            'nik' => '1234567890123457',
            'name' => 'Perempuan Dewasa',
            'gender' => 'P',
            'birth_date' => now()->subYears(30)->toDateString(),
            'dusun' => 'Dusun A',
            'status' => 'active',
        ]);
        Resident::create([
            'nik' => '1234567890123458',
            'name' => 'Umur Tidak Diketahui',
            'gender' => 'P',
            'dusun' => '',
            'status' => 'active',
        ]);
        Resident::create([
            'nik' => '1234567890123459',
            'name' => 'Data Tidak Aktif',
            'gender' => 'L',
            'birth_date' => now()->subYears(40)->toDateString(),
            'dusun' => 'Dusun B',
            'status' => 'inactive',
        ]);

        $this->loginAs($admin->email);

        $this->get('/admin/buku-administrasi/rekapitulasi-penduduk')
            ->assertOk()
            ->assertSee('Buku Rekapitulasi Jumlah Penduduk')
            ->assertSee('Penduduk aktif menurut kelompok umur')
            ->assertSee('0–5 tahun')
            ->assertSee('18–59 tahun')
            ->assertSee('Usia tidak diketahui')
            ->assertSee('Dusun A')
            ->assertSee('Belum diisi')
            ->assertDontSee('Dusun B')
            ->assertSee('/admin/buku-administrasi/rekapitulasi-penduduk', false)
            ->assertSee('<div class="h1 mb-0">3</div>', false)
            ->assertSee('<div class="h1 mb-0">1</div>', false)
            ->assertSee('<div class="h1 mb-0">4</div>', false);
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
