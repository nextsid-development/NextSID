<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\IssuedLetter;
use App\Models\LetterFormat;
use App\Models\Resident;
use App\Models\ResidentServiceAccount;
use App\Models\ResidentServiceDocument;
use App\Models\ResidentServiceMessage;
use App\Models\ResidentServiceRequest;
use App\Models\ResidentServiceSetting;
use App\Models\ResidentServiceType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ResidentServiceTest extends TestCase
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
        Storage::fake('local');
    }

    public function test_resident_can_register_with_matching_identity_and_private_proofs(): void
    {
        $resident = $this->createResident();

        $this->get('/layanan-mandiri/daftar')->assertOk()->assertSee('Pendaftaran Layanan Mandiri');
        $this->get('/layanan-mandiri/masuk')->assertOk()->assertSee('Masuk Layanan Mandiri');

        $this->post('/layanan-mandiri/daftar', $this->registrationData())
            ->assertRedirect('/layanan-mandiri/masuk')
            ->assertSessionHas('status');

        $account = ResidentServiceAccount::query()->where('resident_id', $resident->id)->firstOrFail();
        $this->assertSame('pending', $account->status);
        $this->assertTrue(Hash::check('123456', $account->pin));
        Storage::disk('local')->assertExists($account->scan_ktp_path);
        Storage::disk('local')->assertExists($account->scan_kk_path);
        Storage::disk('local')->assertExists($account->selfie_path);
        $this->assertDatabaseMissing('resident_service_accounts', ['pin' => '123456']);
    }

    public function test_registration_rejects_identity_that_does_not_match_resident_records(): void
    {
        $this->createResident();
        $data = $this->registrationData();
        $data['name'] = 'Nama Tidak Cocok';

        $this->post('/layanan-mandiri/daftar', $data)
            ->assertSessionHasErrors('identity');

        $this->assertDatabaseCount('resident_service_accounts', 0);
    }

    public function test_admin_approval_enables_resident_login(): void
    {
        $resident = $this->createResident();
        $this->post('/layanan-mandiri/daftar', $this->registrationData());
        $account = ResidentServiceAccount::query()->where('resident_id', $resident->id)->firstOrFail();
        $this->from('/layanan-mandiri/masuk')->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/masuk');
        $this->get('/admin/pendaftar-layanan-mandiri/'.$account->id.'/dokumen/ktp')
            ->assertRedirect('/admin/login');

        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $response = $this->postWithCaptcha('/admin/login', [
            'email' => $admin->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin/pendaftar-layanan-mandiri/'.$account->id.'/dokumen/ktp');
        $this->useSessionCookie($response);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Pendaftar layanan mandiri')
            ->assertSee('class="admin-notification-indicator"', false);

        $this->get('/admin/pengaturan-layanan-mandiri')
            ->assertOk()
            ->assertSee('Pendaftaran akun warga');
        $this->get('/admin/pendaftar-layanan-mandiri/'.$account->id)
            ->assertOk()
            ->assertSee('Bukti pendaftaran');
        $this->get('/admin/pendaftar-layanan-mandiri/'.$account->id.'/dokumen/ktp')
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg');

        $this->patch('/admin/pendaftar-layanan-mandiri/'.$account->id, [
            'status' => 'approved',
            'review_note' => 'Identitas sesuai.',
        ])
            ->assertRedirect('/admin/pendaftar-layanan-mandiri/'.$account->id);

        $account->refresh();
        $this->assertSame('approved', $account->status);
        $this->assertSame($admin->id, $account->approved_by);
        $this->assertNotNull($account->approved_at);

        $adminLogout = $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->useSessionCookie($adminLogout);

        $serviceLogin = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($serviceLogin);

        $dashboard = $this->get('/layanan-mandiri/beranda')
            ->assertOk()
            ->assertSee($resident->name)
            ->assertSee('Keamanan akun');
        $this->useSessionCookie($dashboard);
        $this->get('/layanan-mandiri/beranda')->assertOk();
    }

    public function test_registration_can_be_closed_without_disabling_existing_accounts(): void
    {
        ResidentServiceSetting::query()->findOrFail(1)->update(['registration_open' => false]);

        $this->get('/layanan-mandiri/daftar')->assertNotFound();
        $this->post('/layanan-mandiri/daftar', $this->registrationData())->assertNotFound();
    }

    public function test_approved_resident_can_change_pin_after_login(): void
    {
        $resident = $this->createResident();
        $account = ResidentServiceAccount::query()->create([
            'resident_id' => $resident->id,
            'email' => 'warga@example.test',
            'telegram_id' => '123456789',
            'pin' => Hash::make('123456'),
            'status' => 'approved',
            'scan_ktp_path' => 'proof/ktp.jpg',
            'scan_kk_path' => 'proof/kk.jpg',
            'selfie_path' => 'proof/selfie.jpg',
        ]);
        $login = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($login);

        $pinChange = $this->from('/layanan-mandiri/beranda')->post('/layanan-mandiri/ganti-pin', [
            'current_pin' => '123456',
            'pin' => '654321',
            'pin_confirmation' => '654321',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($pinChange);

        $this->assertTrue(Hash::check('654321', $account->fresh()->pin));
        $logout = $this->post('/layanan-mandiri/keluar')
            ->assertRedirect('/layanan-mandiri/masuk');
        $this->useSessionCookie($logout);
        $this->get('/layanan-mandiri/beranda')->assertRedirect('/layanan-mandiri/masuk');
    }

    public function test_resident_can_manage_private_documents(): void
    {
        $account = $this->createApprovedAccount();
        $login = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($login);

        $this->get('/layanan-mandiri/dokumen')
            ->assertOk()
            ->assertSee('Dokumen Pribadi');
        $this->post('/layanan-mandiri/dokumen', [
            'document_type' => 'Kartu Keluarga',
            'name' => 'KK terbaru',
            'file' => UploadedFile::fake()->image('kk.png'),
        ])->assertRedirect('/layanan-mandiri/dokumen');

        $document = ResidentServiceDocument::query()->firstOrFail();
        $this->assertSame($account->id, $document->resident_service_account_id);
        Storage::disk('local')->assertExists($document->path);
        $this->get('/layanan-mandiri/dokumen')
            ->assertOk()
            ->assertSee('KK terbaru')
            ->assertSee('kk.png');
        $this->get('/layanan-mandiri/dokumen/'.$document->id.'/unduh')
            ->assertOk()
            ->assertDownload('kk.png');

        $this->delete('/layanan-mandiri/dokumen/'.$document->id)
            ->assertRedirect('/layanan-mandiri/dokumen');
        $this->assertDatabaseMissing('resident_service_documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($document->path);
    }

    public function test_resident_cannot_access_another_accounts_private_documents(): void
    {
        $account = $this->createApprovedAccount();
        $otherResident = Resident::query()->create([
            'nik' => '3201010101010003',
            'name' => 'Warga Lain',
            'gender' => 'P',
            'birth_date' => '1991-02-03',
            'status' => 'active',
        ]);
        $otherAccount = ResidentServiceAccount::query()->create([
            'resident_id' => $otherResident->id,
            'email' => 'warga-lain@example.test',
            'telegram_id' => '123456790',
            'pin' => Hash::make('123456'),
            'status' => 'approved',
            'scan_ktp_path' => 'proof/other-ktp.jpg',
            'scan_kk_path' => 'proof/other-kk.jpg',
            'selfie_path' => 'proof/other-selfie.jpg',
        ]);
        $document = $otherAccount->documents()->create([
            'document_type' => 'Kartu Keluarga',
            'name' => 'Dokumen warga lain',
            'original_name' => 'kk.png',
            'path' => 'resident-service/desa-contoh/documents/'.$otherAccount->id.'/kk.png',
            'mime_type' => 'image/png',
            'size_bytes' => 100,
        ]);
        Storage::disk('local')->put($document->path, 'private document');

        $login = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($login);

        $this->get('/layanan-mandiri/dokumen/'.$document->id.'/unduh')->assertNotFound();
        $this->delete('/layanan-mandiri/dokumen/'.$document->id)->assertNotFound();
        $this->assertDatabaseHas('resident_service_documents', ['id' => $document->id]);
        Storage::disk('local')->assertExists($document->path);
    }

    public function test_resident_document_upload_rejects_unsupported_file_types(): void
    {
        $account = $this->createApprovedAccount();
        $login = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($login);

        $this->withoutExceptionHandling();
        try {
            $this->post('/layanan-mandiri/dokumen', [
                'document_type' => 'Berkas',
                'name' => 'Berkas yang tidak didukung',
                'file' => UploadedFile::fake()->create('script.svg', 10, 'image/svg+xml'),
            ]);

            $this->fail('Unggahan dengan format berkas yang tidak didukung harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('file', $exception->errors());
        }

        $this->assertDatabaseCount('resident_service_documents', 0);
    }

    public function test_resident_can_message_the_village_and_receive_an_admin_reply(): void
    {
        $account = $this->createApprovedAccount();
        $login = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($login);

        $this->post('/layanan-mandiri/pesan', [
            'subject' => 'Permohonan informasi',
            'body' => 'Mohon informasi jadwal pelayanan.',
        ])->assertRedirect('/layanan-mandiri/pesan-keluar');

        $incoming = $account->messages()->where('sender_type', ResidentServiceMessage::SENDER_RESIDENT)->firstOrFail();
        $this->assertFalse($incoming->is_read);

        $admin = User::factory()->create([
            'email' => 'mail-admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $adminLogin = $this->postWithCaptcha('/admin/login', [
            'email' => $admin->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $this->useSessionCookie($adminLogin);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Pesan warga belum dibaca')
            ->assertSee('class="admin-notification-indicator"', false);

        $this->get('/admin/kotak-pesan?box=inbox')
            ->assertOk()
            ->assertSee('Permohonan informasi')
            ->assertSee($account->resident->name);
        $this->get('/admin/kotak-pesan/'.$incoming->id)
            ->assertOk()
            ->assertSee('Mohon informasi jadwal pelayanan.');
        $this->assertTrue($incoming->fresh()->is_read);

        $this->post('/admin/kotak-pesan/'.$incoming->id.'/balas', [
            'subject' => 'Re: Permohonan informasi',
            'body' => 'Pelayanan dibuka pada hari kerja.',
        ])->assertRedirect('/admin/kotak-pesan/'.$incoming->id);

        $outgoing = $account->messages()
            ->where('sender_type', ResidentServiceMessage::SENDER_VILLAGE)
            ->firstOrFail();
        $this->assertFalse($outgoing->is_read);

        $adminLogout = $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->useSessionCookie($adminLogout);
        $residentLogin = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($residentLogin);

        $this->get('/layanan-mandiri/pesan-masuk')
            ->assertOk()
            ->assertSee('Re: Permohonan informasi');
        $this->get('/layanan-mandiri/pesan/'.$outgoing->id)
            ->assertOk()
            ->assertSee('Pelayanan dibuka pada hari kerja.')
            ->assertSee('Pemerintah Desa');
        $this->assertTrue($outgoing->fresh()->is_read);
    }

    public function test_resident_message_rate_limit_is_per_account_and_one_minute(): void
    {
        $account = $this->createApprovedAccount();
        $login = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($login);

        $payload = ['subject' => 'Pesan', 'body' => 'Isi pesan warga.'];
        $this->post('/layanan-mandiri/pesan', $payload)
            ->assertRedirect('/layanan-mandiri/pesan-keluar');
        $this->from('/layanan-mandiri/pesan/tulis')
            ->post('/layanan-mandiri/pesan', $payload)
            ->assertRedirect('/layanan-mandiri/pesan/tulis');

        $this->assertDatabaseCount('resident_service_messages', 1);
    }

    public function test_admin_can_send_and_archive_messages_for_an_approved_resident(): void
    {
        $account = $this->createApprovedAccount();
        $admin = User::factory()->create([
            'email' => 'mail-admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $login = $this->postWithCaptcha('/admin/login', [
            'email' => $admin->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $this->useSessionCookie($login);

        $this->get('/admin/kotak-pesan/tulis?search='.$account->resident->nik)
            ->assertOk()
            ->assertSee($account->resident->name);
        $this->post('/admin/kotak-pesan', [
            'account_id' => $account->id,
            'subject' => 'Informasi layanan',
            'body' => 'Silakan datang pada jam kerja.',
        ])->assertRedirect('/admin/kotak-pesan?box=outbox');

        $message = $account->messages()->firstOrFail();
        $this->assertSame(ResidentServiceMessage::SENDER_VILLAGE, $message->sender_type);
        $this->patch('/admin/kotak-pesan/'.$message->id.'/arsip')
            ->assertRedirect('/admin/kotak-pesan?box=archived');
        $this->assertTrue($message->fresh()->is_archived);

        $adminLogout = $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->useSessionCookie($adminLogout);
        $residentLogin = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($residentLogin);
        $this->get('/layanan-mandiri/pesan-masuk')
            ->assertOk()
            ->assertSee('Informasi layanan');
        $this->get('/layanan-mandiri/pesan/'.$message->id)
            ->assertOk()
            ->assertSee('Silakan datang pada jam kerja.');
    }

    public function test_resident_cannot_open_another_accounts_message(): void
    {
        $account = $this->createApprovedAccount();
        $otherResident = Resident::query()->create([
            'nik' => '3201010101010003',
            'name' => 'Warga Lain',
            'gender' => 'P',
            'birth_date' => '1991-02-03',
            'status' => 'active',
        ]);
        $otherAccount = ResidentServiceAccount::query()->create([
            'resident_id' => $otherResident->id,
            'email' => 'warga-lain@example.test',
            'telegram_id' => '123456790',
            'pin' => Hash::make('123456'),
            'status' => 'approved',
            'scan_ktp_path' => 'proof/other-ktp.jpg',
            'scan_kk_path' => 'proof/other-kk.jpg',
            'selfie_path' => 'proof/other-selfie.jpg',
        ]);
        $otherMessage = $otherAccount->messages()->create([
            'sender_type' => ResidentServiceMessage::SENDER_VILLAGE,
            'subject' => 'Pesan privat warga lain',
            'body' => 'Isi privat.',
        ]);
        $login = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($login);

        $this->get('/layanan-mandiri/pesan/'.$otherMessage->id)->assertNotFound();
    }

    public function test_resident_can_submit_a_request_with_only_their_matching_private_documents(): void
    {
        $account = $this->createApprovedAccount();
        $otherAccount = $this->createApprovedAccountFor('3201010101010004', 'warga-lain@example.test');
        $kkDocument = $this->createServiceDocument($account, 'Kartu Keluarga');
        $ktpDocument = $this->createServiceDocument($account, 'KTP');
        $otherDocument = $this->createServiceDocument($otherAccount, 'Kartu Keluarga');
        $type = ResidentServiceType::query()->create([
            'name' => 'Surat Keterangan',
            'description' => 'Pengajuan surat keterangan.',
            'required_documents' => ['Kartu Keluarga', 'KTP'],
            'letter_format_id' => LetterFormat::query()->where('slug', 'surat-keterangan-umum')->value('id'),
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $login = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($login);

        $this->get('/layanan-mandiri/permohonan/buat')
            ->assertOk()
            ->assertSee('Surat Keterangan')
            ->assertSee('Kartu Keluarga')
            ->assertSee('KTP');

        $this->from('/layanan-mandiri/permohonan/buat')
            ->post('/layanan-mandiri/permohonan', [
                'service_type_id' => $type->id,
                'contact_phone' => '08123456789',
                'details' => 'Untuk keperluan administrasi.',
                'documents' => [
                    $otherDocument->id,
                    $ktpDocument->id,
                ],
            ])
            ->assertRedirect();
        $this->assertDatabaseCount('resident_service_requests', 0);

        $this->post('/layanan-mandiri/permohonan', [
            'service_type_id' => $type->id,
            'contact_phone' => '08123456789',
            'details' => 'Untuk keperluan administrasi.',
            'documents' => [
                $kkDocument->id,
                $ktpDocument->id,
            ],
        ])->assertRedirect('/layanan-mandiri/permohonan/1');

        $serviceRequest = ResidentServiceRequest::query()->with('documents.document')->firstOrFail();
        $this->assertSame(ResidentServiceRequest::UNDER_REVIEW, $serviceRequest->status);
        $this->assertSame($account->id, $serviceRequest->resident_service_account_id);
        $this->assertCount(2, $serviceRequest->documents);
        $this->assertDatabaseHas('resident_service_request_status_logs', [
            'resident_service_request_id' => $serviceRequest->id,
            'from_status' => null,
            'to_status' => ResidentServiceRequest::UNDER_REVIEW,
            'actor_type' => 'resident',
        ]);
        $this->get('/layanan-mandiri/permohonan/'.$serviceRequest->id)
            ->assertOk()
            ->assertSee('Riwayat status');

        $this->delete('/layanan-mandiri/dokumen/'.$kkDocument->id)
            ->assertRedirect();
        $this->assertDatabaseHas('resident_service_documents', ['id' => $kkDocument->id]);
    }

    public function test_service_request_status_follows_opensid_sequence_and_resident_can_complete_or_cancel(): void
    {
        $account = $this->createApprovedAccount();
        $document = $this->createServiceDocument($account, 'Kartu Keluarga');
        $replacementDocument = $this->createServiceDocument($account, 'Kartu Keluarga');
        $type = ResidentServiceType::query()->create([
            'name' => 'Surat Pengantar',
            'required_documents' => ['Kartu Keluarga'],
            'letter_format_id' => LetterFormat::query()->where('slug', 'surat-keterangan-umum')->value('id'),
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $residentLogin = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($residentLogin);
        $this->post('/layanan-mandiri/permohonan', [
            'service_type_id' => $type->id,
            'documents' => [$document->id],
        ])->assertRedirect('/layanan-mandiri/permohonan/1');
        $serviceRequest = ResidentServiceRequest::query()->firstOrFail();

        $admin = User::factory()->create([
            'email' => 'service-admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $adminLogin = $this->postWithCaptcha('/admin/login', [
            'email' => $admin->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $this->useSessionCookie($adminLogin);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Permohonan surat menunggu pemeriksaan')
            ->assertSee('class="admin-notification-indicator"', false);

        $this->get('/admin/permohonan-surat')
            ->assertOk()
            ->assertSee($account->resident->name)
            ->assertSee('Surat Pengantar');
        $this->get('/admin/permohonan-surat/'.$serviceRequest->id)
            ->assertOk()
            ->assertSee('Dokumen persyaratan');
        $this->get('/admin/permohonan-surat/'.$serviceRequest->id.'/dokumen/'.$serviceRequest->documents()->firstOrFail()->id)
            ->assertOk()
            ->assertDownload('kartu-keluarga.pdf');
        $this->delete('/admin/jenis-layanan-surat/'.$type->id)
            ->assertRedirect();
        $this->assertDatabaseHas('resident_service_types', ['id' => $type->id]);
        $this->patch('/admin/permohonan-surat/'.$serviceRequest->id, [
            'status' => ResidentServiceRequest::INCOMPLETE,
        ])->assertRedirect();
        $this->assertSame(ResidentServiceRequest::UNDER_REVIEW, $serviceRequest->fresh()->status);
        $this->patch('/admin/permohonan-surat/'.$serviceRequest->id, [
            'status' => ResidentServiceRequest::INCOMPLETE,
            'review_note' => 'Tambahkan keterangan tujuan surat.',
        ])->assertRedirect('/admin/permohonan-surat/'.$serviceRequest->id);
        $this->assertSame(ResidentServiceRequest::INCOMPLETE, $serviceRequest->fresh()->status);
        $requestDocument = $serviceRequest->documents()->firstOrFail();

        $adminLogout = $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->useSessionCookie($adminLogout);
        $residentLogin = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($residentLogin);
        $this->get('/layanan-mandiri/permohonan/'.$serviceRequest->id)
            ->assertOk()
            ->assertSee('Tambahkan keterangan tujuan surat.')
            ->assertSee('name="documents['.$requestDocument->id.']"', false)
            ->assertSee('Dokumen Pribadi');

        $otherAccount = $this->createApprovedAccountFor('3201010101010011', 'other@example.test');
        $foreignDocument = $this->createServiceDocument($otherAccount, 'Kartu Keluarga');
        $this->from('/layanan-mandiri/permohonan/'.$serviceRequest->id)
            ->post('/layanan-mandiri/permohonan/'.$serviceRequest->id.'/lengkapi', [
                'documents' => [$requestDocument->id => $foreignDocument->id],
            ])
            ->assertRedirect('/layanan-mandiri/permohonan/'.$serviceRequest->id);
        $this->assertSame($document->id, $requestDocument->fresh()->resident_service_document_id);

        $this->post('/layanan-mandiri/permohonan/'.$serviceRequest->id.'/lengkapi', [
            'contact_phone' => '08123456789',
            'details' => 'Untuk pengurusan administrasi.',
            'documents' => [$requestDocument->id => $replacementDocument->id],
        ])->assertRedirect('/layanan-mandiri/permohonan/'.$serviceRequest->id);
        $this->assertSame($replacementDocument->id, $requestDocument->fresh()->resident_service_document_id);
        $this->post('/layanan-mandiri/permohonan/'.$serviceRequest->id.'/batalkan')
            ->assertRedirect('/layanan-mandiri/permohonan/'.$serviceRequest->id);
        $this->assertSame(ResidentServiceRequest::CANCELLED, $serviceRequest->fresh()->status);

        $this->post('/layanan-mandiri/permohonan', [
            'service_type_id' => $type->id,
            'documents' => [$document->id],
        ])->assertRedirect('/layanan-mandiri/permohonan/2');
        $secondRequest = ResidentServiceRequest::query()->findOrFail(2);
        $adminLogin = $this->postWithCaptcha('/admin/login', [
            'email' => $admin->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $this->useSessionCookie($adminLogin);

        $this->patch('/admin/permohonan-surat/'.$secondRequest->id, [
            'status' => ResidentServiceRequest::READY_FOR_PICKUP,
        ])->assertRedirect();
        $this->assertSame(ResidentServiceRequest::UNDER_REVIEW, $secondRequest->fresh()->status);
        $this->patch('/admin/permohonan-surat/'.$secondRequest->id, [
            'status' => ResidentServiceRequest::AWAITING_SIGNATURE,
        ])->assertRedirect('/admin/permohonan-surat/'.$secondRequest->id);
        $letter = IssuedLetter::query()->where('service_request_id', $secondRequest->id)->firstOrFail();
        $this->assertSame(IssuedLetter::STATUS_DRAFT, $letter->status);
        $this->assertStringContainsString('Warga Layanan', $letter->body);
        $this->patch('/admin/surat/'.$letter->id.'/status', [
            'status' => IssuedLetter::STATUS_ISSUED,
        ])->assertRedirect('/admin/surat/'.$letter->id);
        $this->assertSame(ResidentServiceRequest::READY_FOR_PICKUP, $secondRequest->fresh()->status);
        $this->patch('/admin/permohonan-surat/'.$secondRequest->id, [
            'status' => ResidentServiceRequest::PICKED_UP,
        ])->assertRedirect('/admin/permohonan-surat/'.$secondRequest->id);
        $this->assertSame(ResidentServiceRequest::PICKED_UP, $secondRequest->fresh()->status);
        $this->assertDatabaseCount('resident_service_request_status_logs', 8);
    }

    public function test_admin_can_manage_service_types_and_document_requirements(): void
    {
        $account = $this->createApprovedAccount();
        $admin = User::factory()->create([
            'email' => 'service-type-admin@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $login = $this->postWithCaptcha('/admin/login', [
            'email' => $admin->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $this->useSessionCookie($login);

        $this->get('/admin/jenis-layanan-surat')
            ->assertOk()
            ->assertSee('Jenis Layanan Surat');
        $this->get('/admin/jenis-layanan-surat/create')
            ->assertOk()
            ->assertSee('Persyaratan dokumen');
        $this->post('/admin/jenis-layanan-surat', [
            'name' => 'Surat Keterangan Domisili',
            'description' => 'Layanan surat domisili.',
            'required_documents' => "Kartu Keluarga\nKTP",
            'letter_format_id' => LetterFormat::query()->where('slug', 'surat-keterangan-umum')->value('id'),
            'sort_order' => 1,
            'is_active' => 1,
        ])->assertRedirect('/admin/jenis-layanan-surat');

        $type = ResidentServiceType::query()->firstOrFail();
        $this->assertSame(['Kartu Keluarga', 'KTP'], $type->required_documents);
        $this->get('/admin/jenis-layanan-surat/'.$type->id.'/edit')
            ->assertOk()
            ->assertSee('Surat Keterangan Domisili');
        $this->put('/admin/jenis-layanan-surat/'.$type->id, [
            'name' => 'Surat Keterangan Domisili',
            'description' => '',
            'required_documents' => 'Kartu Keluarga',
            'sort_order' => 1,
            'is_active' => 0,
        ])->assertRedirect('/admin/jenis-layanan-surat');
        $this->assertFalse($type->fresh()->is_active);

        $adminLogout = $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->useSessionCookie($adminLogout);
        $residentLogin = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($residentLogin);
        $this->get('/layanan-mandiri/permohonan/buat')->assertNotFound();
    }

    public function test_operator_with_letter_permissions_can_review_requests_but_not_edit_formats(): void
    {
        $account = $this->createApprovedAccount();
        $format = LetterFormat::query()->where('slug', 'surat-keterangan-umum')->firstOrFail();
        $type = ResidentServiceType::query()->create([
            'name' => 'Surat Keterangan Operator',
            'required_documents' => [],
            'letter_format_id' => $format->id,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $serviceRequest = $account->serviceRequests()->create([
            'resident_service_type_id' => $type->id,
            'service_name' => $type->name,
            'status' => ResidentServiceRequest::UNDER_REVIEW,
        ]);
        $operator = User::factory()->create([
            'email' => 'letter-operator@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => false,
            'role' => 'operator',
        ]);

        $login = $this->postWithCaptcha('/admin/login', [
            'email' => $operator->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $this->useSessionCookie($login);

        $this->get('/admin/permohonan-surat')
            ->assertOk()
            ->assertSee($serviceRequest->service_name);
        $this->patch('/admin/permohonan-surat/'.$serviceRequest->id, [
            'status' => ResidentServiceRequest::AWAITING_SIGNATURE,
        ])->assertRedirect('/admin/permohonan-surat/'.$serviceRequest->id);
        $this->assertDatabaseHas('issued_letters', [
            'service_request_id' => $serviceRequest->id,
            'created_by' => $operator->id,
        ]);
        $this->get('/admin/pengaturan-surat')->assertForbidden();
    }

    public function test_resident_form_values_generate_a_safe_letter_and_sync_pickup_status(): void
    {
        $account = $this->createApprovedAccount();
        $format = LetterFormat::query()->create([
            'name' => 'Surat Keterangan Tujuan',
            'slug' => 'surat-keterangan-tujuan',
            'kind' => 'standard',
            'code' => 'SKT',
            'number_format' => '[kode_surat]/[nomor,3]/[kode_desa]/[bulan_romawi]/[tahun]',
            'logo_source' => 'village',
            'form_fields' => [
                ['key' => 'tujuan_surat', 'label' => 'Tujuan surat', 'type' => 'text', 'required' => true],
            ],
            'template' => '<p>Tujuan: {{tujuan_surat}}</p><p>Nama: {{nama}}</p>',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $type = ResidentServiceType::query()->create([
            'name' => 'Surat Keterangan Tujuan',
            'required_documents' => [],
            'letter_format_id' => $format->id,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $residentLogin = $this->postWithCaptcha('/layanan-mandiri/masuk', [
            'nik' => $account->resident->nik,
            'pin' => '123456',
        ])->assertRedirect('/layanan-mandiri/beranda');
        $this->useSessionCookie($residentLogin);
        $this->get('/layanan-mandiri/permohonan/buat')
            ->assertOk()
            ->assertSee('Tujuan surat')
            ->assertSee('name="form_data[tujuan_surat]"', false);
        $this->from('/layanan-mandiri/permohonan/buat')
            ->post('/layanan-mandiri/permohonan', [
                'service_type_id' => $type->id,
            ])
            ->assertRedirect('/layanan-mandiri/permohonan/buat');
        $this->assertDatabaseCount('resident_service_requests', 0);

        $this->post('/layanan-mandiri/permohonan', [
            'service_type_id' => $type->id,
            'form_data' => ['tujuan_surat' => '<script>alert(1)</script>'],
        ])->assertRedirect('/layanan-mandiri/permohonan/1');
        $serviceRequest = ResidentServiceRequest::query()->firstOrFail();
        $this->assertSame('<script>alert(1)</script>', $serviceRequest->form_data['tujuan_surat']);

        $admin = User::factory()->create([
            'email' => 'template-approver@example.test',
            'password' => 'correct horse battery staple',
            'is_admin' => true,
        ]);
        $adminLogin = $this->postWithCaptcha('/admin/login', [
            'email' => $admin->email,
            'password' => 'correct horse battery staple',
        ])->assertRedirect('/admin');
        $this->useSessionCookie($adminLogin);
        $this->patch('/admin/permohonan-surat/'.$serviceRequest->id, [
            'status' => ResidentServiceRequest::AWAITING_SIGNATURE,
        ])->assertRedirect('/admin/permohonan-surat/'.$serviceRequest->id);

        $letter = IssuedLetter::query()->where('service_request_id', $serviceRequest->id)->firstOrFail();
        $this->assertStringNotContainsString('<script>', $letter->body);
        $this->assertStringContainsString('&lt;script&gt;', $letter->body);
        $this->patch('/admin/surat/'.$letter->id.'/status', [
            'status' => IssuedLetter::STATUS_ISSUED,
        ])->assertRedirect('/admin/surat/'.$letter->id);
        $this->assertSame(ResidentServiceRequest::READY_FOR_PICKUP, $serviceRequest->fresh()->status);
    }

    private function createResident(): Resident
    {
        $family = Family::query()->create(['kk_number' => '3201010101010001']);

        return Resident::query()->create([
            'nik' => '3201010101010002',
            'kk_number' => $family->kk_number,
            'name' => 'Warga Layanan',
            'gender' => 'L',
            'birth_date' => '1990-01-02',
            'status' => 'active',
            'family_id' => $family->id,
        ]);
    }

    private function createApprovedAccount(): ResidentServiceAccount
    {
        $resident = $this->createResident();

        return ResidentServiceAccount::query()->create([
            'resident_id' => $resident->id,
            'email' => 'warga@example.test',
            'telegram_id' => '123456789',
            'pin' => Hash::make('123456'),
            'status' => 'approved',
            'scan_ktp_path' => 'proof/ktp.jpg',
            'scan_kk_path' => 'proof/kk.jpg',
            'selfie_path' => 'proof/selfie.jpg',
        ]);
    }

    private function createApprovedAccountFor(string $nik, string $email): ResidentServiceAccount
    {
        $resident = Resident::query()->create([
            'nik' => $nik,
            'name' => 'Warga Lain',
            'gender' => 'P',
            'birth_date' => '1991-02-03',
            'status' => 'active',
        ]);

        return ResidentServiceAccount::query()->create([
            'resident_id' => $resident->id,
            'email' => $email,
            'telegram_id' => '123456790',
            'pin' => Hash::make('123456'),
            'status' => 'approved',
            'scan_ktp_path' => 'proof/other-ktp.jpg',
            'scan_kk_path' => 'proof/other-kk.jpg',
            'selfie_path' => 'proof/other-selfie.jpg',
        ]);
    }

    private function createServiceDocument(ResidentServiceAccount $account, string $type): ResidentServiceDocument
    {
        $document = $account->documents()->create([
            'document_type' => $type,
            'name' => $type.' terbaru',
            'original_name' => Str::slug($type).'.pdf',
            'path' => 'resident-service/desa-contoh/documents/'.$account->id.'/'.Str::slug($type).'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
        ]);
        Storage::disk('local')->put($document->path, 'private document');

        return $document;
    }

    private function registrationData(): array
    {
        return [
            'name' => 'Warga Layanan',
            'birth_date' => '1990-01-02',
            'nik' => '3201010101010002',
            'kk_number' => '3201010101010001',
            'email' => 'warga@example.test',
            'telegram_id' => '123456789',
            'pin' => '123456',
            'pin_confirmation' => '123456',
            'scan_ktp' => UploadedFile::fake()->image('ktp.jpg'),
            'scan_kk' => UploadedFile::fake()->image('kk.jpg'),
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ];
    }

    private function useSessionCookie(TestResponse $response): void
    {
        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === 'nextsid-desa-contoh-session');
        $this->assertNotNull($sessionCookie);
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->disableCookieEncryption();
    }
}
