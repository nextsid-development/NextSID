<?php

namespace App\Http\Controllers;

use App\Models\Resident;
use App\Models\ResidentServiceAccount;
use App\Models\ResidentServiceMessage;
use App\Models\ResidentServiceRequest;
use App\Models\ResidentServiceSetting;
use App\Models\ResidentServiceType;
use App\Services\CaptchaChallenge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ResidentServiceController extends Controller
{
    public function registrationForm(Request $request): View
    {
        abort_unless(ResidentServiceSetting::query()->findOrFail(1)->registration_open, 404);

        return view('service.register', [
            'village' => $request->attributes->get('village'),
            'servicePath' => $this->servicePath($request),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless(ResidentServiceSetting::query()->findOrFail(1)->registration_open, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'nik' => ['required', 'digits:16'],
            'kk_number' => ['required', 'digits:16'],
            'email' => ['required', 'email', 'max:255', Rule::unique('resident_service_accounts', 'email')],
            'telegram_id' => ['required', 'regex:/^[0-9]{1,20}$/', Rule::unique('resident_service_accounts', 'telegram_id')],
            'pin' => ['required', 'digits:6', 'confirmed'],
            'scan_ktp' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'scan_kk' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'selfie' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
        ], [
            'pin.digits' => 'PIN harus terdiri dari 6 angka.',
            'pin.confirmed' => 'Konfirmasi PIN tidak sama.',
            '*.max' => 'Setiap foto bukti maksimal berukuran 1 MB.',
        ]);

        $resident = Resident::query()
            ->where('nik', $data['nik'])
            ->where('name', $data['name'])
            ->whereDate('birth_date', $data['birth_date'])
            ->where('status', 'active')
            ->whereHas('family', fn ($query) => $query->where('kk_number', $data['kk_number']))
            ->first();

        if ($resident === null) {
            throw ValidationException::withMessages([
                'identity' => 'Data nama, tanggal lahir, NIK, dan nomor KK tidak cocok dengan data penduduk desa.',
            ]);
        }

        if ($resident->serviceAccount()->exists()) {
            throw ValidationException::withMessages([
                'nik' => 'Penduduk ini sudah pernah mendaftar Layanan Mandiri.',
            ]);
        }

        $slug = (string) $request->attributes->get('village')['slug'];
        $directory = 'resident-service/'.$slug;
        $storedPaths = [];
        $created = false;

        try {
            foreach ([
                'scan_ktp' => 'scan_ktp',
                'scan_kk' => 'scan_kk',
                'selfie' => 'selfie',
            ] as $field => $column) {
                $path = $request->file($field)->store($directory, 'local');

                if (! is_string($path) || $path === '') {
                    throw new RuntimeException("Bukti pendaftaran [{$field}] gagal disimpan.");
                }

                $storedPaths[$column] = $path;
            }

            DB::transaction(function () use ($data, $resident, $storedPaths): void {
                ResidentServiceAccount::query()->create([
                    'resident_id' => $resident->id,
                    'email' => $data['email'],
                    'telegram_id' => $data['telegram_id'],
                    'pin' => Hash::make($data['pin']),
                    'status' => 'pending',
                    'scan_ktp_path' => $storedPaths['scan_ktp'],
                    'scan_kk_path' => $storedPaths['scan_kk'],
                    'selfie_path' => $storedPaths['selfie'],
                ]);
            });
            $created = true;
        } finally {
            if (! $created) {
                foreach ($storedPaths as $path) {
                    if (! Storage::disk('local')->delete($path)) {
                        throw new RuntimeException("Bukti pendaftaran [{$path}] gagal dibersihkan setelah pendaftaran dibatalkan.");
                    }
                }
            }
        }

        return redirect()
            ->to($this->servicePath($request).'/masuk')
            ->with('status', 'Pendaftaran diterima dan menunggu pemeriksaan administrator desa.');
    }

    public function loginForm(Request $request, CaptchaChallenge $captcha): View
    {
        return view('service.login', [
            'village' => $request->attributes->get('village'),
            'servicePath' => $this->servicePath($request),
            'captcha' => $captcha->issue($request, 'resident-login'),
        ]);
    }

    public function login(Request $request, CaptchaChallenge $captcha): RedirectResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'digits:16'],
            'pin' => ['required', 'digits:6'],
            'captcha_token' => ['required', 'string', 'size:48'],
            'captcha_answer' => ['required', 'digits_between:1,2'],
        ]);
        $captcha->assertValid($request, 'resident-login');
        $key = Str::transliterate($data['nik'].'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'nik' => 'Terlalu banyak percobaan masuk. Coba kembali dalam satu menit.',
            ]);
        }

        $account = ResidentServiceAccount::query()
            ->with('resident')
            ->whereHas('resident', fn ($query) => $query->where('nik', $data['nik']))
            ->first();

        if ($account === null || $account->status !== 'approved' || ! Hash::check($data['pin'], $account->pin)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'nik' => 'NIK atau PIN salah, atau akun belum disetujui.',
            ]);
        }

        RateLimiter::clear($key);
        $account->update(['last_login_at' => now()]);
        $request->session()->regenerate();
        $request->session()->put('resident_service_account_id', $account->id);

        return redirect()->to($this->servicePath($request).'/beranda');
    }

    public function dashboard(Request $request): View
    {
        $account = $this->serviceAccount($request);

        return view('service.dashboard', [
            'village' => $request->attributes->get('village'),
            'servicePath' => $this->servicePath($request),
            'account' => $account,
            'unreadMessages' => $account->messages()
                ->where('sender_type', ResidentServiceMessage::SENDER_VILLAGE)
                ->where('is_read', false)
                ->where('is_archived', false)
                ->count(),
            'openRequests' => $account->serviceRequests()
                ->whereNotIn('status', [
                    ResidentServiceRequest::PICKED_UP,
                    ResidentServiceRequest::CANCELLED,
                ])
                ->count(),
        ]);
    }

    public function inbox(Request $request): View
    {
        return $this->messagesView($request, ResidentServiceMessage::SENDER_VILLAGE, 'Pesan Masuk');
    }

    public function outbox(Request $request): View
    {
        return $this->messagesView($request, ResidentServiceMessage::SENDER_RESIDENT, 'Pesan Keluar');
    }

    public function documents(Request $request): View
    {
        $documents = $this->serviceAccount($request)
            ->documents()
            ->latest()
            ->paginate(15);

        return view('service.documents.index', [
            'village' => $request->attributes->get('village'),
            'servicePath' => $this->servicePath($request),
            'documents' => $documents,
        ]);
    }

    public function serviceRequests(Request $request): View
    {
        $requests = $this->serviceAccount($request)
            ->serviceRequests()
            ->with('issuedLetter')
            ->latest()
            ->paginate(15);

        return view('service.requests.index', [
            'village' => $request->attributes->get('village'),
            'servicePath' => $this->servicePath($request),
            'requests' => $requests,
            'statuses' => ResidentServiceRequest::STATUSES,
        ]);
    }

    public function createServiceRequest(Request $request): View
    {
        $account = $this->serviceAccount($request);
        $types = ResidentServiceType::query()
            ->with('letterFormat')
            ->where('is_active', true)
            ->whereHas('letterFormat', fn ($query) => $query->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        abort_if($types->isEmpty(), 404);

        return view('service.requests.form', [
            'village' => $request->attributes->get('village'),
            'servicePath' => $this->servicePath($request),
            'types' => $types,
            'documents' => $account->documents()->latest()->get(),
            'type' => null,
            'serviceRequest' => null,
            'statuses' => ResidentServiceRequest::STATUSES,
        ]);
    }

    public function storeServiceRequest(Request $request): RedirectResponse
    {
        $account = $this->serviceAccount($request);
        $data = $request->validate([
            'service_type_id' => [
                'required',
                'integer',
                Rule::exists('resident_service_types', 'id')->where('is_active', true),
            ],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'details' => ['nullable', 'string', 'max:5000'],
        ]);
        $type = ResidentServiceType::query()
            ->with('letterFormat')
            ->where('is_active', true)
            ->findOrFail($data['service_type_id']);
        if (! $type->letterFormat?->is_active) {
            throw ValidationException::withMessages([
                'service_type_id' => 'Jenis layanan ini belum memiliki format surat aktif.',
            ]);
        }
        $formData = $this->validatedRequestFields($request, $type);
        $requirements = $type->required_documents ?? [];
        $rules = [];

        if ($requirements !== []) {
            $rules['documents'] = ['required', 'array'];

            foreach ($requirements as $index => $requirement) {
                $rules['documents.'.$index] = [
                    'required',
                    'integer',
                ];
            }

            $request->validate($rules, [
                'documents.*.required' => 'Pilih dokumen untuk setiap persyaratan.',
            ]);

            foreach ($requirements as $index => $requirement) {
                $document = $account->documents()->find($request->input('documents.'.$index));

                if ($document === null || strcasecmp($document->document_type, $requirement) !== 0) {
                    throw ValidationException::withMessages([
                        'documents.'.$index => "Pilih dokumen milik akun Anda yang berjenis {$requirement}.",
                    ]);
                }
            }
        }

        $serviceRequest = DB::transaction(function () use ($account, $type, $requirements, $data, $formData, $request): ResidentServiceRequest {
            $serviceRequest = $account->serviceRequests()->create([
                'resident_service_type_id' => $type->id,
                'service_name' => $type->name,
                'contact_phone' => isset($data['contact_phone']) ? trim($data['contact_phone']) : null,
                'details' => isset($data['details']) ? trim($data['details']) : null,
                'form_data' => $formData,
                'status' => ResidentServiceRequest::UNDER_REVIEW,
            ]);

            foreach ($requirements as $index => $requirement) {
                $serviceRequest->documents()->create([
                    'resident_service_document_id' => $request->integer('documents.'.$index),
                    'requirement_name' => $requirement,
                ]);
            }

            $serviceRequest->statusLogs()->create([
                'from_status' => null,
                'to_status' => ResidentServiceRequest::UNDER_REVIEW,
                'actor_type' => 'resident',
                'changed_by' => null,
                'note' => null,
            ]);

            return $serviceRequest;
        });

        return redirect()
            ->to($this->servicePath($request).'/permohonan/'.$serviceRequest->id)
            ->with('status', 'Permohonan surat berhasil dikirim dan sedang diperiksa oleh pemerintah desa.');
    }

    /**
     * @return array<string, string>
     */
    private function validatedRequestFields(Request $request, ResidentServiceType $type): array
    {
        $fields = $type->letterFormat?->form_fields ?? [];
        $keys = array_column($fields, 'key');
        $rules = [
            'form_data' => $keys === []
                ? ['prohibited']
                : ['nullable', 'array:'.implode(',', $keys)],
        ];

        foreach ($fields as $field) {
            $key = $field['key'];
            $rules['form_data.'.$key] = [
                ($field['required'] ?? false) ? 'required' : 'nullable',
                match ($field['type'] ?? 'text') {
                    'date' => 'date',
                    'number' => 'numeric',
                    default => 'string',
                },
                'max:5000',
            ];
        }

        $validated = $request->validate($rules);
        $values = $validated['form_data'] ?? [];

        return collect($values)
            ->mapWithKeys(fn (mixed $value, string $key): array => [$key => trim((string) $value)])
            ->all();
    }

    public function showServiceRequest(Request $request, int $serviceRequest): View
    {
        $account = $this->serviceAccount($request);
        $serviceRequest = $account->serviceRequests()
            ->with(['serviceType.letterFormat', 'issuedLetter', 'documents.document', 'statusLogs.actor'])
            ->findOrFail($serviceRequest);

        return view('service.requests.show', [
            'village' => $request->attributes->get('village'),
            'servicePath' => $this->servicePath($request),
            'serviceRequest' => $serviceRequest,
            'documents' => $account->documents()->latest()->get(),
            'statuses' => ResidentServiceRequest::STATUSES,
        ]);
    }

    public function cancelServiceRequest(Request $request, int $serviceRequest): RedirectResponse
    {
        $account = $this->serviceAccount($request);
        $serviceRequest = $account->serviceRequests()->findOrFail($serviceRequest);

        DB::transaction(function () use ($serviceRequest): void {
            $lockedRequest = ResidentServiceRequest::query()->lockForUpdate()->findOrFail($serviceRequest->id);

            if (! in_array($lockedRequest->status, [
                ResidentServiceRequest::INCOMPLETE,
                ResidentServiceRequest::UNDER_REVIEW,
            ], true)) {
                throw ValidationException::withMessages([
                    'request' => 'Permohonan hanya dapat dibatalkan sebelum menunggu tanda tangan.',
                ]);
            }

            $previousStatus = $lockedRequest->status;
            $lockedRequest->update([
                'status' => ResidentServiceRequest::CANCELLED,
            ]);
            $lockedRequest->statusLogs()->create([
                'from_status' => $previousStatus,
                'to_status' => ResidentServiceRequest::CANCELLED,
                'actor_type' => 'resident',
                'changed_by' => null,
                'note' => 'Dibatalkan oleh warga.',
            ]);
        });

        return redirect()
            ->to($this->servicePath($request).'/permohonan/'.$serviceRequest->id)
            ->with('status', 'Permohonan surat berhasil dibatalkan.');
    }

    public function completeServiceRequest(Request $request, int $serviceRequest): RedirectResponse
    {
        $account = $this->serviceAccount($request);
        $serviceRequest = $account->serviceRequests()
            ->with(['documents', 'serviceType.letterFormat'])
            ->findOrFail($serviceRequest);
        $rules = [
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'details' => ['nullable', 'string', 'max:5000'],
        ];

        foreach ($serviceRequest->documents as $requestDocument) {
            $rules['documents.'.$requestDocument->id] = ['required', 'integer'];
        }

        $data = $request->validate($rules, [
            'documents.*.required' => 'Pilih dokumen untuk setiap persyaratan.',
        ]);
        $formData = $this->validatedRequestFields($request, $serviceRequest->serviceType);

        DB::transaction(function () use ($account, $serviceRequest, $data, $formData): void {
            $lockedRequest = ResidentServiceRequest::query()->lockForUpdate()->findOrFail($serviceRequest->id);

            if ($lockedRequest->status !== ResidentServiceRequest::INCOMPLETE) {
                throw ValidationException::withMessages([
                    'request' => 'Permohonan ini tidak sedang menunggu kelengkapan dari warga.',
                ]);
            }

            foreach ($lockedRequest->documents()->lockForUpdate()->get() as $requestDocument) {
                $document = $account->documents()
                    ->whereKey($data['documents'][$requestDocument->id])
                    ->lockForUpdate()
                    ->first();

                if ($document === null || strcasecmp($document->document_type, $requestDocument->requirement_name) !== 0) {
                    throw ValidationException::withMessages([
                        'documents.'.$requestDocument->id => "Pilih dokumen milik akun Anda yang berjenis {$requestDocument->requirement_name}.",
                    ]);
                }

                $requestDocument->update([
                    'resident_service_document_id' => $document->id,
                ]);
            }

            $lockedRequest->update([
                'status' => ResidentServiceRequest::UNDER_REVIEW,
                'contact_phone' => isset($data['contact_phone']) ? trim($data['contact_phone']) : null,
                'details' => isset($data['details']) ? trim($data['details']) : null,
                'form_data' => $formData,
                'review_note' => null,
            ]);
            $lockedRequest->statusLogs()->create([
                'from_status' => ResidentServiceRequest::INCOMPLETE,
                'to_status' => ResidentServiceRequest::UNDER_REVIEW,
                'actor_type' => 'resident',
                'changed_by' => null,
                'note' => 'Warga mengirimkan kelengkapan permohonan.',
            ]);
        });

        return redirect()
            ->to($this->servicePath($request).'/permohonan/'.$serviceRequest->id)
            ->with('status', 'Kelengkapan berhasil dikirim kembali untuk diperiksa.');
    }

    public function uploadDocument(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'document_type' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:160'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'file.mimes' => 'Dokumen harus berupa PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran dokumen maksimal 5 MB.',
        ]);
        $account = $this->serviceAccount($request);
        $file = $request->file('file');
        $slug = (string) $request->attributes->get('village')['slug'];
        $path = $file->store("resident-service/{$slug}/documents/{$account->id}", 'local');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Dokumen warga gagal disimpan.');
        }

        try {
            $account->documents()->create([
                'document_type' => trim($data['document_type']),
                'name' => trim($data['name']),
                'original_name' => Str::substr($file->getClientOriginalName(), 0, 255),
                'path' => $path,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => $file->getSize(),
            ]);
        } catch (Throwable $exception) {
            if (! Storage::disk('local')->delete($path)) {
                throw new RuntimeException("Dokumen [{$path}] gagal dibersihkan setelah penyimpanan data dibatalkan.", 0, $exception);
            }

            throw $exception;
        }

        return redirect()
            ->to($this->servicePath($request).'/dokumen')
            ->with('status', 'Dokumen berhasil disimpan secara privat.');
    }

    public function downloadDocument(Request $request, int $documentId): StreamedResponse
    {
        $document = $this->serviceAccount($request)->documents()->findOrFail($documentId);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->path), 404);

        return $disk->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
        ]);
    }

    public function deleteDocument(Request $request, int $documentId): RedirectResponse
    {
        $document = $this->serviceAccount($request)->documents()->findOrFail($documentId);

        if ($document->serviceRequests()->exists()) {
            throw ValidationException::withMessages([
                'document' => 'Dokumen tidak dapat dihapus karena masih digunakan pada permohonan surat.',
            ]);
        }

        $disk = Storage::disk('local');

        if ($disk->exists($document->path) && ! $disk->delete($document->path)) {
            throw new RuntimeException("Dokumen [{$document->path}] gagal dihapus.");
        }

        $document->delete();

        return redirect()
            ->to($this->servicePath($request).'/dokumen')
            ->with('status', 'Dokumen berhasil dihapus.');
    }

    public function composeMessage(Request $request): View
    {
        return view('service.messages.compose', [
            'village' => $request->attributes->get('village'),
            'servicePath' => $this->servicePath($request),
        ]);
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);
        $account = $this->serviceAccount($request);
        DB::transaction(function () use ($account, $data): void {
            $lockedAccount = ResidentServiceAccount::query()->lockForUpdate()->findOrFail($account->id);
            $sentRecently = $lockedAccount->messages()
                ->where('sender_type', ResidentServiceMessage::SENDER_RESIDENT)
                ->where('created_at', '>=', now()->subSeconds(60))
                ->exists();

            if ($sentRecently) {
                throw ValidationException::withMessages([
                    'body' => 'Anda mencapai batas pengiriman pesan. Silakan coba kembali setelah 60 detik.',
                ]);
            }

            $lockedAccount->messages()->create([
                'sender_type' => ResidentServiceMessage::SENDER_RESIDENT,
                'subject' => trim($data['subject']),
                'body' => trim($data['body']),
            ]);
        });

        return redirect()
            ->to($this->servicePath($request).'/pesan-keluar')
            ->with('status', 'Pesan berhasil dikirim ke pemerintah desa.');
    }

    public function showMessage(Request $request, ResidentServiceMessage $message): View
    {
        $account = $this->serviceAccount($request);
        abort_unless((int) $message->resident_service_account_id === (int) $account->id, 404);

        if ($message->sender_type === ResidentServiceMessage::SENDER_VILLAGE && ! $message->is_read) {
            $message->update(['is_read' => true, 'read_at' => now()]);
        }

        return view('service.messages.show', [
            'village' => $request->attributes->get('village'),
            'servicePath' => $this->servicePath($request),
            'message' => $message,
        ]);
    }

    public function changePin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_pin' => ['required', 'digits:6'],
            'pin' => ['required', 'digits:6', 'confirmed'],
        ]);
        $account = $request->attributes->get('resident_service_account');

        if (! Hash::check($data['current_pin'], $account->pin)) {
            throw ValidationException::withMessages([
                'current_pin' => 'PIN saat ini tidak sesuai.',
            ]);
        }

        $account->update(['pin' => Hash::make($data['pin'])]);

        return back()->with('status', 'PIN Layanan Mandiri berhasil diperbarui.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('resident_service_account_id');
        $request->session()->regenerate();

        return redirect()->to($this->servicePath($request).'/masuk');
    }

    private function servicePath(Request $request): string
    {
        return rtrim((string) $request->attributes->get('village_home_path'), '/').'/layanan-mandiri';
    }

    private function messagesView(Request $request, string $senderType, string $title): View
    {
        $messages = $this->serviceAccount($request)
            ->messages()
            ->where('sender_type', $senderType)
            ->latest()
            ->paginate(15);

        return view('service.messages.index', [
            'village' => $request->attributes->get('village'),
            'servicePath' => $this->servicePath($request),
            'messages' => $messages,
            'title' => $title,
            'folder' => $senderType === ResidentServiceMessage::SENDER_VILLAGE ? 'inbox' : 'outbox',
        ]);
    }

    private function serviceAccount(Request $request): ResidentServiceAccount
    {
        $account = $request->attributes->get('resident_service_account');
        abort_unless($account instanceof ResidentServiceAccount, 403);

        return $account;
    }
}
