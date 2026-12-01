@extends('layouts.app')

@section('title', 'Buat Permohonan Surat')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <div class="page-pretitle">Layanan warga · {{ $village['name'] }}</div>
                    <h1 class="mb-0">Buat Permohonan Surat</h1>
                </div>
                <a class="btn btn-outline-secondary" href="{{ $servicePath }}/permohonan">Kembali</a>
            </div>
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <section class="card">
                <form method="POST" action="{{ $servicePath }}/permohonan">
                    @csrf
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label required" for="service-type">Jenis surat</label>
                            <select class="form-select" id="service-type" name="service_type_id" required>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}" data-type-id="{{ $type->id }}" @selected((string) old('service_type_id', $types->first()->id) === (string) $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-hint" id="service-description">{{ $types->firstWhere('id', old('service_type_id', $types->first()->id))?->description }}</div>
                        </div>
                        @foreach ($types as $type)
                            @php
                                $activeType = (string) $type->id === (string) old('service_type_id', $types->first()->id);
                            @endphp
                            @if ($type->letterFormat?->form_fields)
                                <fieldset class="border rounded p-3 mb-3 service-format-fields" data-type-id="{{ $type->id }}" @if (! $activeType) hidden disabled @endif>
                                    <legend class="float-none w-auto px-2 fs-3">Data surat: {{ $type->name }}</legend>
                                    @foreach ($type->letterFormat->form_fields as $field)
                                        <div class="mb-3">
                                            <label class="form-label {{ ($field['required'] ?? false) ? 'required' : '' }}" for="field-{{ $type->id }}-{{ $field['key'] }}">{{ $field['label'] }}</label>
                                            @if (($field['type'] ?? 'text') === 'textarea')
                                                <textarea class="form-control" id="field-{{ $type->id }}-{{ $field['key'] }}" name="form_data[{{ $field['key'] }}]" rows="3" maxlength="5000" @if (! $activeType) disabled @endif @required($field['required'] ?? false)>{{ old('form_data.'.$field['key']) }}</textarea>
                                            @else
                                                <input class="form-control" id="field-{{ $type->id }}-{{ $field['key'] }}" name="form_data[{{ $field['key'] }}]" type="{{ in_array($field['type'] ?? 'text', ['date', 'number'], true) ? $field['type'] : 'text' }}" maxlength="5000" value="{{ old('form_data.'.$field['key']) }}" @if (! $activeType) disabled @endif @required($field['required'] ?? false)>
                                            @endif
                                        </div>
                                    @endforeach
                                </fieldset>
                            @endif
                            @if ($type->required_documents)
                                <fieldset class="border rounded p-3 mb-3 service-requirements" data-type-id="{{ $type->id }}" @if (! $activeType) hidden @endif>
                                    <legend class="float-none w-auto px-2 fs-3">Persyaratan: {{ $type->name }}</legend>
                                    @foreach ($type->required_documents as $index => $requirement)
                                        @php
                                            $eligibleDocuments = $documents->filter(fn ($document) => strcasecmp($document->document_type, $requirement) === 0);
                                        @endphp
                                        <div class="mb-3">
                                            <label class="form-label required" for="document-{{ $type->id }}-{{ $index }}">{{ $requirement }}</label>
                                            <select class="form-select requirement-document" id="document-{{ $type->id }}-{{ $index }}" name="documents[{{ $index }}]" data-requirement-index="{{ $index }}" @if (! $activeType) disabled @else required @endif>
                                                <option value="">Pilih dokumen {{ $requirement }}</option>
                                                @foreach ($eligibleDocuments as $document)
                                                    <option value="{{ $document->id }}">{{ $document->name }} · {{ $document->original_name }} ({{ $document->created_at->format('d-m-Y') }})</option>
                                                @endforeach
                                            </select>
                                            @if ($eligibleDocuments->isEmpty())
                                                <div class="form-hint">Belum ada dokumen berjenis ini. Simpan terlebih dahulu dari <a href="{{ $servicePath }}/dokumen">Dokumen Pribadi</a>.</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </fieldset>
                            @endif
                        @endforeach
                        <div class="mb-3">
                            <label class="form-label" for="contact-phone">No. HP aktif</label>
                            <input class="form-control" id="contact-phone" name="contact_phone" value="{{ old('contact_phone') }}" maxlength="30" autocomplete="tel">
                        </div>
                        <div>
                            <label class="form-label" for="request-details">Keterangan tambahan</label>
                            <textarea class="form-control" id="request-details" name="details" rows="4" maxlength="5000">{{ old('details') }}</textarea>
                        </div>
                    </div>
                    <div class="card-footer text-end"><button class="btn btn-primary" type="submit">Kirim Permohonan</button></div>
                </form>
            </section>
        </div>
    </div>
    <script>
        (() => {
            const typeSelect = document.getElementById('service-type');
            const description = document.getElementById('service-description');
            const types = @json($types->keyBy('id')->map(fn ($type) => ['description' => $type->description]));
            const syncType = () => {
                const selectedType = typeSelect.value;
                description.textContent = types[selectedType]?.description ?? '';
                document.querySelectorAll('.service-requirements').forEach((fieldset) => {
                    const active = fieldset.dataset.typeId === selectedType;
                    fieldset.hidden = !active;
                    fieldset.querySelectorAll('.requirement-document').forEach((select) => {
                        select.disabled = !active;
                        select.required = active;
                    });
                });
                document.querySelectorAll('.service-format-fields').forEach((fieldset) => {
                    const active = fieldset.dataset.typeId === selectedType;
                    fieldset.hidden = !active;
                    fieldset.disabled = !active;
                });
            };
            typeSelect.addEventListener('change', syncType);
            syncType();
        })();
    </script>
@endsection
