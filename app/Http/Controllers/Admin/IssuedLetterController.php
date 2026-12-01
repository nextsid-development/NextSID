<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IssuedLetter;
use App\Models\LetterFormat;
use App\Models\Resident;
use App\Models\ResidentServiceRequest;
use App\Models\VillageIdentity;
use App\Services\ArticleHtmlSanitizer;
use App\Services\LetterNumberingService;
use App\Services\LetterTemplateRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IssuedLetterController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $status = $status === '' ? null : $status;

        if ($status !== null && ! in_array($status, [
            IssuedLetter::STATUS_DRAFT,
            IssuedLetter::STATUS_ISSUED,
            IssuedLetter::STATUS_CANCELLED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Filter status surat tidak valid.',
            ]);
        }

        $letters = IssuedLetter::query()
            ->with('resident')
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('letter_number', 'like', '%'.$search.'%')
                        ->orWhere('letter_type', 'like', '%'.$search.'%')
                        ->orWhere('subject', 'like', '%'.$search.'%')
                        ->orWhereHas('resident', function ($query) use ($search): void {
                            $query->where('name', 'like', '%'.$search.'%')
                                ->orWhere('nik', 'like', '%'.$search.'%');
                        });
                });
            })
            ->latest('letter_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.letters.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'letters' => $letters,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new IssuedLetter, false);
    }

    public function store(
        Request $request,
        LetterNumberingService $numbering,
        LetterTemplateRenderer $renderer,
    ): RedirectResponse {
        $format = null;
        if ($request->filled('letter_format_id')) {
            $format = LetterFormat::query()
                ->where('is_active', true)
                ->findOrFail($request->integer('letter_format_id'));
        }

        $data = $this->validatedData($request, null, $format);
        $resident = Resident::query()->where('nik', $data['resident_nik'])->firstOrFail();
        unset($data['resident_nik']);

        if ($format !== null) {
            $identity = VillageIdentity::query()->find(1);
            $village = $request->attributes->get('village', []);
            $letterDate = new \DateTimeImmutable($data['letter_date']);
            $letterNumber = $numbering->next($format, $village, $letterDate);
            $values = [
                ...($data['form_data'] ?? []),
                'nomor_surat' => $letterNumber,
                'tanggal_surat' => $letterDate->format('d-m-Y'),
                'kode_surat' => $format->code ?: '',
                'jenis_surat' => $format->name,
                'nama_desa' => $identity?->village_name ?: ($village['name'] ?? ''),
                'jabatan_penandatangan' => 'Kepala Desa',
                'nama_penandatangan' => $identity?->head_name ?: ($village['head_name'] ?? ''),
                'nip_penandatangan' => $identity?->head_nip ?: '',
                'nama' => $resident->name,
                'nik' => $resident->nik,
                'alamat' => $resident->address ?: '',
                'keperluan' => $data['subject'],
            ];
            unset($data['form_data']);
            $data['letter_number'] = $letterNumber;
            $data['letter_type'] = $format->name;
            $data['letter_format_id'] = $format->id;
            $data['template_values'] = $values;
            $data['recipient_name'] = $resident->name;
            $data['recipient_address'] = $resident->address;
            $data['body'] = $renderer->render($format, $values);
        }

        $letter = IssuedLetter::create([
            ...$data,
            'resident_id' => $resident->getKey(),
            'status' => IssuedLetter::STATUS_DRAFT,
            'created_by' => $request->user()->getAuthIdentifier(),
        ]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/surat/'.$letter->id)
            ->with('status', 'Draf surat berhasil dibuat.');
    }

    public function show(Request $request, IssuedLetter $letter): View
    {
        $letter->load(['resident', 'format', 'serviceRequest', 'creator', 'issuer', 'canceller']);

        return view('admin.letters.show', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'letter' => $letter,
        ]);
    }

    public function edit(Request $request, IssuedLetter $letter): View
    {
        $this->ensureDraft($letter);

        return $this->form($request, $letter, true);
    }

    public function update(
        Request $request,
        IssuedLetter $letter,
        ArticleHtmlSanitizer $sanitizer,
    ): RedirectResponse {
        $this->ensureDraft($letter);

        $data = $this->validatedData($request, $letter);
        if ($letter->letter_format_id !== null) {
            $data['body'] = $sanitizer->sanitize($data['body']);
        }
        $resident = Resident::query()->where('nik', $data['resident_nik'])->firstOrFail();
        unset($data['resident_nik']);

        $letter->update([
            ...$data,
            'resident_id' => $resident->getKey(),
        ]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/surat/'.$letter->id)
            ->with('status', 'Draf surat berhasil diperbarui.');
    }

    public function updateStatus(Request $request, IssuedLetter $letter): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([IssuedLetter::STATUS_ISSUED, IssuedLetter::STATUS_CANCELLED])],
            'cancellation_reason' => [
                'nullable',
                'required_if:status,cancelled',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use ($request, $letter, $data): void {
            $lockedLetter = IssuedLetter::query()
                ->lockForUpdate()
                ->findOrFail($letter->getKey());
            $serviceRequest = ResidentServiceRequest::query()
                ->lockForUpdate()
                ->find($lockedLetter->service_request_id);

            if ($lockedLetter->status === IssuedLetter::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => 'Surat yang sudah dibatalkan tidak dapat diubah kembali.',
                ]);
            }

            if ($data['status'] === IssuedLetter::STATUS_ISSUED) {
                if ($lockedLetter->status !== IssuedLetter::STATUS_DRAFT) {
                    throw ValidationException::withMessages([
                        'status' => 'Hanya draf yang dapat diterbitkan.',
                    ]);
                }

                if ($serviceRequest !== null && $serviceRequest->status !== ResidentServiceRequest::AWAITING_SIGNATURE) {
                    throw ValidationException::withMessages([
                        'status' => 'Permohonan terkait tidak lagi berada pada tahap menunggu tanda tangan.',
                    ]);
                }

                $lockedLetter->status = IssuedLetter::STATUS_ISSUED;
                $lockedLetter->issued_by = $request->user()->getAuthIdentifier();
                $lockedLetter->issued_at = now();

                if ($serviceRequest !== null) {
                    $serviceRequest->update([
                        'status' => ResidentServiceRequest::READY_FOR_PICKUP,
                        'reviewed_by' => $request->user()->getAuthIdentifier(),
                        'reviewed_at' => now(),
                    ]);
                    $serviceRequest->statusLogs()->create([
                        'from_status' => ResidentServiceRequest::AWAITING_SIGNATURE,
                        'to_status' => ResidentServiceRequest::READY_FOR_PICKUP,
                        'actor_type' => 'admin',
                        'changed_by' => $request->user()->getAuthIdentifier(),
                        'note' => 'Surat '.$lockedLetter->letter_number.' telah diterbitkan.',
                    ]);
                }
            } else {
                if ($serviceRequest !== null) {
                    if ($lockedLetter->status !== IssuedLetter::STATUS_DRAFT
                        || $serviceRequest->status !== ResidentServiceRequest::AWAITING_SIGNATURE) {
                        throw ValidationException::withMessages([
                            'status' => 'Surat yang terkait dengan permohonan hanya dapat dibatalkan saat masih berupa draf.',
                        ]);
                    }

                    $serviceRequest->update([
                        'status' => ResidentServiceRequest::UNDER_REVIEW,
                        'review_note' => 'Surat dibatalkan: '.$data['cancellation_reason'],
                        'reviewed_by' => $request->user()->getAuthIdentifier(),
                        'reviewed_at' => now(),
                    ]);
                    $serviceRequest->statusLogs()->create([
                        'from_status' => ResidentServiceRequest::AWAITING_SIGNATURE,
                        'to_status' => ResidentServiceRequest::UNDER_REVIEW,
                        'actor_type' => 'admin',
                        'changed_by' => $request->user()->getAuthIdentifier(),
                        'note' => 'Surat '.$lockedLetter->letter_number.' dibatalkan: '.$data['cancellation_reason'],
                    ]);
                    $lockedLetter->service_request_id = null;
                }

                $lockedLetter->status = IssuedLetter::STATUS_CANCELLED;
                $lockedLetter->cancelled_by = $request->user()->getAuthIdentifier();
                $lockedLetter->cancelled_at = now();
                $lockedLetter->cancellation_reason = $data['cancellation_reason'];
            }

            $lockedLetter->save();
        });

        return redirect()
            ->to($request->attributes->get('admin_path').'/surat/'.$letter->id)
            ->with('status', $data['status'] === IssuedLetter::STATUS_ISSUED
                ? 'Surat berhasil diterbitkan.'
                : 'Surat berhasil dibatalkan.');
    }

    private function form(Request $request, IssuedLetter $letter, bool $editing): View
    {
        if ($editing) {
            $letter->load(['resident', 'format']);
        }

        return view('admin.letters.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'letter' => $letter,
            'editing' => $editing,
            'formats' => LetterFormat::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    /**
     * @return array{letter_number: string, letter_type: string, resident_nik: string, letter_date: string, subject: string, body: string}
     */
    private function validatedData(
        Request $request,
        ?IssuedLetter $letter = null,
        ?LetterFormat $format = null,
    ): array {
        $uniqueNumber = Rule::unique('issued_letters', 'letter_number');

        if ($letter !== null) {
            $uniqueNumber->ignore($letter->getKey());
        }

        $rules = [
            'letter_number' => [$format === null ? 'required' : 'nullable', 'string', 'max:100', $uniqueNumber],
            'letter_format_id' => ['nullable', 'integer', Rule::exists('letter_formats', 'id')->where('is_active', true)],
            'letter_type' => ['required', 'string', 'max:150'],
            'resident_nik' => ['required', 'digits:16', Rule::exists('residents', 'nik')],
            'letter_date' => ['required', 'date'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => [$format === null ? 'required' : 'nullable', 'string', 'max:20000'],
        ];

        if ($format !== null) {
            $keys = array_column($format->form_fields ?? [], 'key');
            $rules['form_data'] = $keys === []
                ? ['prohibited']
                : ['nullable', 'array:'.implode(',', $keys)];
            foreach ($format->form_fields ?? [] as $field) {
                $rules['form_data.'.$field['key']] = [
                    ($field['required'] ?? false) ? 'required' : 'nullable',
                    match ($field['type'] ?? 'text') {
                        'date' => 'date',
                        'number' => 'numeric',
                        default => 'string',
                    },
                    'max:5000',
                ];
            }
        } else {
            $rules['letter_format_id'] = ['prohibited'];
        }

        return $request->validate($rules);
    }

    private function ensureDraft(IssuedLetter $letter): void
    {
        if ($letter->status !== IssuedLetter::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'letter' => 'Surat yang sudah diterbitkan atau dibatalkan tidak dapat diedit.',
            ]);
        }
    }
}
