<?php

namespace Tests\Feature;

use App\Models\IssuedLetter;
use App\Models\LetterFormat;
use App\Models\Resident;
use App\Models\User;
use App\Services\LetterNumberingService;
use App\Services\LetterTemplateRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminLetterFormatsTest extends TestCase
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
        Storage::fake('public');
    }

    public function test_admin_can_configure_a_sanitized_letter_format_and_automatic_numbering(): void
    {
        $admin = User::factory()->create([
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/pengaturan-surat')
            ->assertOk()
            ->assertSee('Format surat');

        $this->post('/admin/pengaturan-surat', [
            'name' => 'Surat Keterangan Kegiatan',
            'kind' => 'standard',
            'code' => 'SKK',
            'number_format' => '[kode_surat]/[nomor,3]/[kode_desa]/[bulan_romawi]/[tahun]',
            'logo_source' => 'village',
            'form_fields' => 'tujuan_surat|Tujuan surat|text|required',
            'template' => '<p>Kepada {{tujuan_surat}}</p><script>window.bad = true</script>',
            'sort_order' => 5,
            'is_active' => 1,
        ])->assertRedirect('/admin/pengaturan-surat');

        $format = LetterFormat::query()->where('slug', 'surat-keterangan-kegiatan')->firstOrFail();
        $this->assertStringNotContainsString('<script', $format->template);
        $this->assertSame('tujuan_surat', $format->form_fields[0]['key']);

        $first = app(LetterNumberingService::class)->next(
            $format,
            ['slug' => 'desa-contoh'],
            Carbon::create(2026, 11, 26),
        );
        $second = app(LetterNumberingService::class)->next(
            $format,
            ['slug' => 'desa-contoh'],
            Carbon::create(2026, 11, 26),
        );
        $this->assertSame('SKK/001/desa-contoh/XI/2026', $first);
        $this->assertSame('SKK/002/desa-contoh/XI/2026', $second);

        $rendered = app(LetterTemplateRenderer::class)->render($format, [
            'tujuan_surat' => '<script>alert(1)</script>',
        ]);
        $this->assertStringNotContainsString('<script>', $rendered);
        $this->assertStringContainsString('&lt;script&gt;', $rendered);

        $this->get('/admin/pengaturan-surat/'.$format->id.'/edit')
            ->assertOk()
            ->assertSee('Surat Keterangan Kegiatan');
    }

    public function test_garuda_logo_format_requires_a_verified_uploaded_asset(): void
    {
        $admin = User::factory()->create([
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $this->loginAs($admin->email);

        $response = $this->from('/admin/pengaturan-surat/create')
            ->post('/admin/pengaturan-surat', [
                'name' => 'Format Berlogo Garuda',
                'kind' => 'dinas',
                'code' => 'SD',
                'number_format' => '[kode_surat]/[nomor,3]/[tahun]',
                'logo_source' => 'garuda',
                'form_fields' => '',
                'template' => '<p>Isi surat</p>',
                'sort_order' => 1,
                'is_active' => 1,
            ]);
        $response->assertRedirect('/admin/pengaturan-surat/create');
        $errors = $response->getSession()->get('errors');
        $this->assertTrue($errors->getBag('default')->has('garuda_logo'));

        $this->assertDatabaseMissing('letter_formats', ['slug' => 'format-berlogo-garuda']);

        $this->post('/admin/pengaturan-surat', [
            'name' => 'Format Berlogo Garuda',
            'kind' => 'dinas',
            'code' => 'SD',
            'number_format' => '[kode_surat]/[nomor,3]/[tahun]',
            'logo_source' => 'garuda',
            'garuda_logo' => UploadedFile::fake()->image('garuda.png'),
            'form_fields' => '',
            'template' => '<p>Isi surat</p>',
            'sort_order' => 1,
            'is_active' => 1,
        ])->assertRedirect('/admin/pengaturan-surat');

        $format = LetterFormat::query()->where('slug', 'format-berlogo-garuda')->firstOrFail();
        $this->assertStringStartsWith('letter-formats/desa-contoh/format-berlogo-garuda/', $format->garuda_logo_path);
        Storage::disk('public')->assertExists($format->garuda_logo_path);
    }

    public function test_admin_can_create_a_manual_letter_from_a_configured_format(): void
    {
        $admin = User::factory()->create([
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $resident = Resident::query()->create([
            'nik' => '3201010101010002',
            'name' => 'Warga Format',
            'gender' => 'L',
            'address' => 'Dusun Tengah',
            'status' => 'active',
        ]);
        $format = LetterFormat::query()->create([
            'name' => 'Surat Dinas Uji',
            'slug' => 'surat-dinas-uji',
            'kind' => 'dinas',
            'code' => 'SD',
            'number_format' => '[kode_surat]/[nomor,3]/[kode_desa]/[bulan_romawi]/[tahun]',
            'logo_source' => 'village',
            'form_fields' => [
                ['key' => 'tujuan_surat', 'label' => 'Tujuan surat', 'type' => 'text', 'required' => true],
            ],
            'template' => '<p>Kepada {{tujuan_surat}}, {{nama}}.</p>',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->loginAs($admin->email);

        $this->get('/admin/surat/create')->assertOk()->assertSee('Format surat');
        $this->post('/admin/surat', [
            'letter_format_id' => $format->id,
            'letter_type' => $format->name,
            'resident_nik' => $resident->nik,
            'letter_date' => '2026-11-26',
            'subject' => 'Undangan koordinasi',
            'form_data' => ['tujuan_surat' => '<script>alert(1)</script>'],
        ])->assertRedirect('/admin/surat/1');

        $letter = IssuedLetter::query()->firstOrFail();
        $this->assertSame($format->id, $letter->letter_format_id);
        $this->assertSame('SD/001/desa-contoh/XI/2026', $letter->letter_number);
        $this->assertStringNotContainsString('<script>', $letter->body);
        $this->assertStringContainsString('&lt;script&gt;', $letter->body);
        $this->assertStringContainsString('Warga Format', $letter->body);
    }

    private function loginAs(string $email): void
    {
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'nextsid-desa-contoh-session');

        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}
