@extends('layouts.app')

@section('title', 'Rincian Permohonan Surat')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <div class="page-pretitle">Layanan warga · {{ $village['name'] }}</div>
                    <h1 class="mb-0">Rincian Permohonan Surat</h1>
                </div>
                <a class="btn btn-outline-secondary" href="{{ $servicePath }}/permohonan">Kembali ke permohonan</a>
            </div>
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="row row-cards">
                <div class="col-lg-7">
                    <section class="card h-100">
                        <div class="card-header"><h2 class="card-title">{{ $serviceRequest->service_name }}</h2></div>
                        <dl class="card-body mb-0">
                            <dt class="text-secondary">Tanggal pengajuan</dt><dd>{{ $serviceRequest->created_at->format('d-m-Y H:i') }}</dd>
                            <dt class="text-secondary">Status</dt><dd><span class="badge bg-blue-lt">{{ $statuses[$serviceRequest->status] }}</span></dd>
                            <dt class="text-secondary">No. HP aktif</dt><dd>{{ $serviceRequest->contact_phone ?: '—' }}</dd>
                            <dt class="text-secondary">Keterangan</dt><dd>{{ $serviceRequest->details ?: '—' }}</dd>
                            @foreach ($serviceRequest->form_data ?? [] as $fieldKey => $fieldValue)
                                @php
                                    $field = collect($serviceRequest->serviceType->letterFormat?->form_fields ?? [])->firstWhere('key', $fieldKey);
                                @endphp
                                <dt class="text-secondary">{{ $field['label'] ?? $fieldKey }}</dt><dd>{{ $fieldValue }}</dd>
                            @endforeach
                            @if ($serviceRequest->issuedLetter)
                                <dt class="text-secondary">Nomor surat</dt><dd>{{ $serviceRequest->issuedLetter->letter_number }}</dd>
                            @endif
                            @if ($serviceRequest->review_note)
                                <dt class="text-secondary">Catatan pemerintah desa</dt><dd>{{ $serviceRequest->review_note }}</dd>
                            @endif
                        </dl>
                    </section>
                </div>
                <div class="col-lg-5">
                    <section class="card h-100">
                        <div class="card-header"><h2 class="card-title">Dokumen persyaratan</h2></div>
                        <div class="list-group list-group-flush">
                            @forelse ($serviceRequest->documents as $requestDocument)
                                <div class="list-group-item">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <div class="fw-semibold">{{ $requestDocument->requirement_name }}</div>
                                            <div class="text-secondary small">{{ $requestDocument->document->name }} · {{ $requestDocument->document->original_name }}</div>
                                        </div>
                                        <a class="btn btn-sm btn-outline-primary" href="{{ $servicePath }}/dokumen/{{ $requestDocument->document->id }}/unduh">Unduh</a>
                                    </div>
                                </div>
                            @empty
                                <div class="list-group-item text-secondary">Tidak ada dokumen digital yang dipersyaratkan.</div>
                            @endforelse
                        </div>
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
                                    <div class="text-secondary small">{{ $log->actor_type === 'admin' ? 'Pemerintah desa' : 'Warga' }}</div>
                                    @if ($log->note)<div class="mt-1">{{ $log->note }}</div>@endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                </div>
                @if ($serviceRequest->status === \App\Models\ResidentServiceRequest::INCOMPLETE)
                    <div class="col-12">
                        <section class="card">
                            <div class="card-header"><h2 class="card-title">Kirim kelengkapan</h2></div>
                            <form method="POST" action="{{ $servicePath }}/permohonan/{{ $serviceRequest->id }}/lengkapi">
                                @csrf
                                <div class="card-body">
                                    @foreach ($serviceRequest->serviceType->letterFormat?->form_fields ?? [] as $field)
                                        <div class="mb-3">
                                            <label class="form-label {{ ($field['required'] ?? false) ? 'required' : '' }}" for="field-{{ $field['key'] }}">{{ $field['label'] }}</label>
                                            @if (($field['type'] ?? 'text') === 'textarea')
                                                <textarea class="form-control" id="field-{{ $field['key'] }}" name="form_data[{{ $field['key'] }}]" rows="3" maxlength="5000" @required($field['required'] ?? false)>{{ old('form_data.'.$field['key'], $serviceRequest->form_data[$field['key']] ?? '') }}</textarea>
                                            @else
                                                <input class="form-control" id="field-{{ $field['key'] }}" name="form_data[{{ $field['key'] }}]" type="{{ in_array($field['type'] ?? 'text', ['date', 'number'], true) ? $field['type'] : 'text' }}" maxlength="5000" value="{{ old('form_data.'.$field['key'], $serviceRequest->form_data[$field['key']] ?? '') }}" @required($field['required'] ?? false)>
                                            @endif
                                        </div>
                                    @endforeach
                                    @foreach ($serviceRequest->documents as $requestDocument)
                                        @php
                                            $eligibleDocuments = $documents->filter(fn ($document) => strcasecmp($document->document_type, $requestDocument->requirement_name) === 0);
                                        @endphp
                                        <div class="mb-3">
                                            <label class="form-label required" for="request-document-{{ $requestDocument->id }}">{{ $requestDocument->requirement_name }}</label>
                                            <select class="form-select" id="request-document-{{ $requestDocument->id }}" name="documents[{{ $requestDocument->id }}]" required>
                                                <option value="">Pilih dokumen {{ $requestDocument->requirement_name }}</option>
                                                @foreach ($eligibleDocuments as $document)
                                                    <option value="{{ $document->id }}" @selected((string) old('documents.'.$requestDocument->id, $requestDocument->resident_service_document_id) === (string) $document->id)>{{ $document->name }} · {{ $document->original_name }} ({{ $document->created_at->format('d-m-Y') }})</option>
                                                @endforeach
                                            </select>
                                            @if ($eligibleDocuments->isEmpty())
                                                <div class="form-hint">Unggah dokumen berjenis ini terlebih dahulu melalui <a href="{{ $servicePath }}/dokumen">Dokumen Pribadi</a>.</div>
                                            @endif
                                        </div>
                                    @endforeach
                                    @if ($serviceRequest->documents->isNotEmpty())
                                        <div class="form-hint mb-3">Pilih dokumen yang benar untuk setiap persyaratan. Dokumen yang dipilih akan dikirim kembali ke pemerintah desa bersama permohonan ini. Untuk mengunggah dokumen baru, buka <a href="{{ $servicePath }}/dokumen">Dokumen Pribadi</a>.</div>
                                    @endif
                                    <div class="mb-3">
                                        <label class="form-label" for="contact-phone">No. HP aktif</label>
                                        <input class="form-control" id="contact-phone" name="contact_phone" value="{{ old('contact_phone', $serviceRequest->contact_phone) }}" maxlength="30">
                                    </div>
                                    <div>
                                        <label class="form-label" for="request-details">Keterangan tambahan</label>
                                        <textarea class="form-control" id="request-details" name="details" rows="4" maxlength="5000">{{ old('details', $serviceRequest->details) }}</textarea>
                                    </div>
                                </div>
                                <div class="card-footer text-end"><button class="btn btn-primary" type="submit">Kirim kembali untuk diperiksa</button></div>
                            </form>
                        </section>
                    </div>
                @endif
                @if (in_array($serviceRequest->status, [\App\Models\ResidentServiceRequest::INCOMPLETE, \App\Models\ResidentServiceRequest::UNDER_REVIEW], true))
                    <div class="col-12 text-end">
                        <form method="POST" action="{{ $servicePath }}/permohonan/{{ $serviceRequest->id }}/batalkan" onsubmit="return confirm('Batalkan permohonan ini?')">
                            @csrf
                            <button class="btn btn-outline-danger" type="submit">Batalkan permohonan</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
