<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IssuedLetter;
use App\Models\LetterFormat;
use App\Models\ResidentServiceRequest;
use App\Models\VillageIdentity;
use App\Services\LetterNumberingService;
use App\Services\LetterTemplateRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResidentServiceRequestAdminController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $requests = ResidentServiceRequest::query()
            ->with(['account.resident', 'serviceType.letterFormat', 'issuedLetter'])
            ->when(
                is_numeric($status) && array_key_exists((int) $status, ResidentServiceRequest::STATUSES),
                fn ($query) => $query->where('status', (int) $status)
            )
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.service-requests.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'requests' => $requests,
            'status' => $status,
            'statuses' => ResidentServiceRequest::STATUSES,
        ]);
    }

    public function show(Request $request, ResidentServiceRequest $serviceRequest): View
    {
        $serviceRequest->load([
            'account.resident.family',
            'serviceType',
            'serviceType.letterFormat',
            'issuedLetter.format',
            'documents.document',
            'reviewer',
        ]);

        return view('admin.service-requests.show', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'serviceRequest' => $serviceRequest,
            'statuses' => ResidentServiceRequest::STATUSES,
            'nextStatuses' => $this->nextStatuses($serviceRequest->status),
        ]);
    }

    public function downloadDocument(
        ResidentServiceRequest $serviceRequest,
        int $requestDocument
    ): StreamedResponse {
        $link = $serviceRequest->documents()->with('document')->findOrFail($requestDocument);
        $document = $link->document;
        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->path), 404);

        return $disk->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
        ]);
    }

    public function updateStatus(
        Request $request,
        ResidentServiceRequest $serviceRequest,
        LetterNumberingService $numbering,
        LetterTemplateRenderer $renderer,
    ): RedirectResponse {
        $data = $request->validate([
            'status' => ['required', 'integer', 'in:'.implode(',', array_keys(ResidentServiceRequest::STATUSES))],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $serviceRequest, $data, $numbering, $renderer): void {
            $lockedRequest = ResidentServiceRequest::query()
                ->with(['account.resident', 'serviceType.letterFormat', 'issuedLetter'])
                ->lockForUpdate()
                ->findOrFail($serviceRequest->id);
            $nextStatus = (int) $data['status'];
            $allowed = $this->nextStatuses($lockedRequest->status);

            if (! in_array($nextStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status tidak mengikuti urutan proses permohonan.',
                ]);
            }

            if ($nextStatus === ResidentServiceRequest::INCOMPLETE && trim((string) ($data['review_note'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'review_note' => 'Catatan kekurangan harus diisi agar warga dapat melengkapi permohonan.',
                ]);
            }

            $previousStatus = $lockedRequest->status;

            if ($nextStatus === ResidentServiceRequest::AWAITING_SIGNATURE) {
                $format = $lockedRequest->serviceType?->letterFormat;
                if (! $format instanceof LetterFormat || ! $format->is_active) {
                    throw ValidationException::withMessages([
                        'status' => 'Pilih dan aktifkan format surat untuk jenis layanan ini sebelum permohonan diteruskan ke tahap tanda tangan.',
                    ]);
                }

                if ($lockedRequest->issuedLetter !== null) {
                    throw ValidationException::withMessages([
                        'status' => 'Permohonan ini sudah memiliki surat terkait. Periksa arsip surat sebelum melanjutkan.',
                    ]);
                }

                $resident = $lockedRequest->account?->resident;
                if ($resident === null) {
                    throw ValidationException::withMessages([
                        'status' => 'Data penduduk pemohon tidak tersedia; draf surat tidak dapat dibuat.',
                    ]);
                }

                $identity = VillageIdentity::query()->find(1);
                $village = $request->attributes->get('village', []);
                $formValues = $lockedRequest->form_data ?? [];
                $letterDate = now();
                $letterNumber = $numbering->next($format, $village, $letterDate);
                $values = [
                    ...$formValues,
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
                    'keperluan' => $formValues['keperluan'] ?? $lockedRequest->details ?? '',
                ];
                $subject = trim((string) ($formValues['keperluan'] ?? $lockedRequest->details ?? ''));

                IssuedLetter::query()->create([
                    'letter_number' => $letterNumber,
                    'letter_type' => $format->name,
                    'letter_format_id' => $format->id,
                    'service_request_id' => $lockedRequest->id,
                    'resident_id' => $resident->id,
                    'recipient_name' => $resident->name,
                    'recipient_address' => $resident->address,
                    'template_values' => $values,
                    'letter_date' => $letterDate->toDateString(),
                    'subject' => $subject !== '' ? $subject : 'Permohonan '.$lockedRequest->service_name,
                    'body' => $renderer->render($format, $values),
                    'status' => IssuedLetter::STATUS_DRAFT,
                    'created_by' => $request->user()?->id,
                ]);
            }

            if ($nextStatus === ResidentServiceRequest::READY_FOR_PICKUP
                && $lockedRequest->issuedLetter?->status !== IssuedLetter::STATUS_ISSUED) {
                throw ValidationException::withMessages([
                    'status' => 'Surat harus diterbitkan sebelum permohonan dinyatakan siap diambil.',
                ]);
            }

            $lockedRequest->update([
                'status' => $nextStatus,
                'review_note' => isset($data['review_note']) ? trim($data['review_note']) : null,
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now(),
            ]);
            $lockedRequest->statusLogs()->create([
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'actor_type' => 'admin',
                'changed_by' => $request->user()?->id,
                'note' => isset($data['review_note']) ? trim($data['review_note']) : null,
            ]);
        });

        return redirect()
            ->to($request->attributes->get('admin_path').'/permohonan-surat/'.$serviceRequest->id)
            ->with('status', 'Status permohonan berhasil diperbarui.');
    }

    private function nextStatuses(int $status): array
    {
        return match ($status) {
            ResidentServiceRequest::INCOMPLETE => [ResidentServiceRequest::UNDER_REVIEW, ResidentServiceRequest::CANCELLED],
            ResidentServiceRequest::UNDER_REVIEW => [
                ResidentServiceRequest::INCOMPLETE,
                ResidentServiceRequest::AWAITING_SIGNATURE,
                ResidentServiceRequest::CANCELLED,
            ],
            ResidentServiceRequest::AWAITING_SIGNATURE => [ResidentServiceRequest::READY_FOR_PICKUP],
            ResidentServiceRequest::READY_FOR_PICKUP => [ResidentServiceRequest::PICKED_UP],
            default => [],
        };
    }
}
