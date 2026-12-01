<?php

namespace Tests\Feature;

use App\Models\IssuedLetter;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminIssuedLettersTest extends TestCase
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

    public function test_admin_can_draft_issue_print_and_cancel_a_letter(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $resident = Resident::create([
            'nik' => '1234567890123456',
            'name' => 'Siti Aminah',
            'gender' => 'P',
            'address' => 'Dusun Tengah',
            'status' => 'active',
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/surat')
            ->assertOk()
            ->assertSee('Arsip surat');
        $this->get('/admin/surat?search=&status=')
            ->assertOk()
            ->assertSee('Arsip surat');

        $this->post('/admin/surat', [
            'letter_number' => '470/01/NSD/2026',
            'letter_type' => 'Surat Keterangan Usaha',
            'resident_nik' => $resident->nik,
            'letter_date' => '2026-11-26',
            'subject' => 'Persyaratan administrasi',
            'body' => '<b>Catatan aman</b>',
        ])->assertRedirect('/admin/surat/1');

        $letter = IssuedLetter::query()->firstOrFail();
        $this->assertSame(IssuedLetter::STATUS_DRAFT, $letter->status);
        $this->get('/admin/surat/'.$letter->id)
            ->assertOk()
            ->assertSee($resident->name)
            ->assertSee('&lt;b&gt;Catatan aman&lt;/b&gt;', false)
            ->assertDontSee('onclick="window.print()"', false);

        $this->patch('/admin/surat/'.$letter->id.'/status', [
            'status' => IssuedLetter::STATUS_ISSUED,
        ])->assertRedirect('/admin/surat/'.$letter->id);

        $this->assertDatabaseHas('issued_letters', [
            'id' => $letter->id,
            'status' => IssuedLetter::STATUS_ISSUED,
            'issued_by' => $admin->id,
        ]);
        $this->get('/admin/surat/'.$letter->id)
            ->assertOk()
            ->assertSee('Cetak surat')
            ->assertSee($letter->letter_number);

        $this->from('/admin/surat/'.$letter->id)
            ->put('/admin/surat/'.$letter->id, [
                'letter_number' => '470/01/NSD/2026',
                'letter_type' => 'Surat Keterangan Usaha',
                'resident_nik' => $resident->nik,
                'letter_date' => '2026-11-26',
                'subject' => 'Tidak boleh diubah setelah terbit',
                'body' => 'Isi baru',
            ])
            ->assertRedirect('/admin/surat/'.$letter->id);
        $this->assertDatabaseHas('issued_letters', [
            'id' => $letter->id,
            'subject' => 'Persyaratan administrasi',
        ]);

        $this->from('/admin/surat/'.$letter->id)
            ->patch('/admin/surat/'.$letter->id.'/status', [
                'status' => IssuedLetter::STATUS_CANCELLED,
            ])
            ->assertRedirect('/admin/surat/'.$letter->id);
        $this->assertDatabaseHas('issued_letters', [
            'id' => $letter->id,
            'status' => IssuedLetter::STATUS_ISSUED,
        ]);

        $this->patch('/admin/surat/'.$letter->id.'/status', [
            'status' => IssuedLetter::STATUS_CANCELLED,
            'cancellation_reason' => 'Dibatalkan atas koreksi data pemohon.',
        ])->assertRedirect('/admin/surat/'.$letter->id);

        $this->assertDatabaseHas('issued_letters', [
            'id' => $letter->id,
            'status' => IssuedLetter::STATUS_CANCELLED,
            'cancelled_by' => $admin->id,
            'cancellation_reason' => 'Dibatalkan atas koreksi data pemohon.',
        ]);
        $this->get('/admin/surat/'.$letter->id)
            ->assertOk()
            ->assertSee('Dibatalkan atas koreksi data pemohon.')
            ->assertDontSee('onclick="window.print()"', false);
    }

    public function test_letter_creation_rejects_duplicate_numbers_and_unknown_residents(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'correct horse battery staple',
        ]);
        $resident = Resident::create([
            'nik' => '1234567890123456',
            'name' => 'Siti Aminah',
            'gender' => 'P',
            'status' => 'active',
        ]);
        $this->loginAs($admin->email);

        $payload = [
            'letter_number' => '470/01/NSD/2026',
            'letter_type' => 'Surat Keterangan Domisili',
            'resident_nik' => $resident->nik,
            'letter_date' => '2026-11-26',
            'subject' => 'Administrasi',
            'body' => 'Isi surat.',
        ];
        $this->post('/admin/surat', $payload)->assertRedirect('/admin/surat/1');

        $this->from('/admin/surat/create')
            ->post('/admin/surat', $payload)
            ->assertRedirect('/admin/surat/create');
        $this->assertDatabaseCount('issued_letters', 1);

        $payload['letter_number'] = '470/02/NSD/2026';
        $payload['resident_nik'] = '9999999999999999';
        $this->from('/admin/surat/create')
            ->post('/admin/surat', $payload)
            ->assertRedirect('/admin/surat/create');
        $this->assertDatabaseCount('issued_letters', 1);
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
