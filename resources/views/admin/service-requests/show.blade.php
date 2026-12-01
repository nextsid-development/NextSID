@extends('layouts.admin')

@section('title', 'Periksa Permohonan Surat')
@section('heading', 'Periksa Permohonan Surat')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <p><a href="{{ $adminPath }}/permohonan-surat">← Kembali ke antrian</a></p>
    <div class="row row-cards">
        <div class="col-lg-5">
            <section class="card h-100">
                <div class="card-header"><h2 class="card-title">Data pemohon</h2></div>
                <dl class="card-body mb-0">
                    <dt class="text-secondary">Nama</dt><dd>{{ $serviceRequest->account->resident->name }}</dd>
                    <dt class="text-secondary">NIK</dt><dd>{{ $serviceRequest->account->resident->nik }}</dd>
                    <dt class="text-secondary">Nomor KK</dt><dd>{{ $serviceRequest->account->resident->family?->kk_number ?? '—' }}</dd>
                    <dt class="text-secondary">No. HP aktif</dt><dd>{{ $serviceRequest->contact_phone ?: '—' }}</dd>
                    <dt class="text-secondary">Jenis surat</dt><dd>{{ $serviceRequest->service_name }}</dd>
                    <dt class="text-secondary">Diajukan</dt><dd>{{ $serviceRequest->created_at->format('d-m-Y H:i') }}</dd>
                    <dt class="text-secondary">Keterangan warga</dt><dd>{{ $serviceRequest->details ?: '—' }}</dd>
                    @foreach ($serviceRequest->form_data ?? [] as $fieldKey => $fieldValue)
                        @php($customField = collect($serviceRequest->serviceType->letterFormat?->form_fields ?? [])->firstWhere('key', $fieldKey))
                        <dt class="text-secondary">{{ $customField['label'] ?? $fieldKey }}</dt>
                        <dd>{{ $fieldValue }}</dd>
                    @endforeach
                </dl>
            </section>
        </div>
        <div class="col-lg-7">
            <section class="card mb-3">
                <div class="card-header"><h2 class="card-title">Dokumen persyaratan</h2></div>
                <div class="list-group list-group-flush">
                    @forelse ($serviceRequest->documents as $requestDocument)
                        <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold">{{ $requestDocument->requirement_name }}</div>
                                <div class="text-secondary small">{{ $requestDocument->document->name }} · {{ $requestDocument->document->original_name }}</div>
                            </div>
                            <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/permohonan-surat/{{ $serviceRequest->id }}/dokumen/{{ $requestDocument->id }}">Unduh</a>
                        </div>
                    @empty
                        <div class="list-group-item text-secondary">Jenis surat ini tidak memerlukan dokumen digital.</div>
                    @endforelse
                </div>
            </section>
            @if ($serviceRequest->issuedLetter)
                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">Surat terkait</h2></div>
                    <div class="card-body">
                        <p class="mb-1"><strong>{{ $serviceRequest->issuedLetter->letter_number }}</strong></p>
                        <p class="text-secondary mb-2">{{ $serviceRequest->issuedLetter->letter_type }} · {{ ucfirst($serviceRequest->issuedLetter->status) }}</p>
                        <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/surat/{{ $serviceRequest->issuedLetter->id }}">Buka surat</a>
                    </div>
                </section>
            @endif
            <section class="card">
                <div class="card-header"><h2 class="card-title">Proses permohonan</h2></div>
                @if ($nextStatuses)
                    <form method="POST" action="{{ $adminPath }}/permohonan-surat/{{ $serviceRequest->id }}">
                        @csrf
                        @method('PATCH')
                        <div class="card-body">
                            <label class="form-label required" for="request-status">Status berikutnya</label>
                            <select class="form-select mb-3" id="request-status" name="status" required>
                                @foreach ($nextStatuses as $nextStatus)
                                    <option value="{{ $nextStatus }}" @selected((string) old('status') === (string) $nextStatus)>{{ $statuses[$nextStatus] }}</option>
                                @endforeach
                            </select>
                            <label class="form-label" for="review-note">Catatan untuk warga</label>
                            <textarea class="form-control" id="review-note" name="review_note" rows="3" maxlength="2000">{{ old('review_note', $serviceRequest->review_note) }}</textarea>
                            <div class="form-hint">Catatan wajib diisi saat status diubah menjadi Belum Lengkap. Pemberitahuan otomatis belum tersedia; gunakan Kotak Pesan untuk menghubungi warga.</div>
                        </div>
                        <div class="card-footer text-end"><button class="btn btn-primary" type="submit">Simpan status</button></div>
                    </form>
                @else
                    <div class="card-body">
                        <p class="mb-1">Status saat ini: <strong>{{ $statuses[$serviceRequest->status] }}</strong></p>
                        <div class="text-secondary">Permohonan ini tidak memiliki perubahan status lanjutan.</div>
                    </div>
                @endif
            </section>
        </div>
        <div class="col-12">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Riwayat status</h2></div>
                <div class="list-group list-group-flush">
                    @foreach ($serviceRequest->statusLogs as $log)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between gap-3">
                                <span class="fw-semibold">{{ $statuses[$log->to_status] }}</span>
                                <time class="text-secondary small">{{ $log->created_at->format('d-m-Y H:i') }}</time>
                            </div>
                            <div class="text-secondary small">
                                {{ $log->actor_type === 'admin' ? 'Pemerintah desa' : 'Warga' }}
                                @if ($log->actor) · {{ $log->actor->name }}@endif
                            </div>
                            @if ($log->note)<div class="mt-1">{{ $log->note }}</div>@endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection
