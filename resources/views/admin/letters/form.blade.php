@extends('layouts.admin')

@section('title', $editing ? 'Ubah draf surat' : 'Buat draf surat')
@section('heading', $editing ? 'Ubah draf surat' : 'Buat draf surat')

@section('content')
    @error('letter')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    <form class="card" method="POST" action="{{ $editing ? $adminPath.'/surat/'.$letter->id : $adminPath.'/surat' }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div class="card-header">
            <h2 class="card-title">Informasi surat</h2>
        </div>
        <div class="card-body">
            <div class="alert alert-info" role="note">
                Pilih format untuk memakai template, kop/logo, dan nomor otomatis. Tanpa format, nomor dan isi surat tetap diisi manual.
            </div>
            <div class="row g-3">
                @unless ($editing)
                    <div class="col-12">
                        <label class="form-label" for="letter-format">Format surat</label>
                        <select class="form-select" id="letter-format" name="letter_format_id" data-letter-format>
                            <option value="">Isi manual</option>
                            @foreach ($formats as $format)
                                <option value="{{ $format->id }}" data-format-name="{{ $format->name }}" @selected((string) old('letter_format_id') === (string) $format->id)>{{ $format->name }}</option>
                            @endforeach
                        </select>
                        <div class="form-hint">Pola penomoran dan format yang aktif diatur pada Pengaturan surat.</div>
                    </div>
                @endunless
                <div class="col-md-6">
                    <label class="form-label required" for="letter_number">Nomor surat</label>
                    <input class="form-control @error('letter_number') is-invalid @enderror" id="letter_number" name="letter_number" data-letter-number value="{{ old('letter_number', $letter->letter_number) }}" maxlength="100" @required($editing || ! old('letter_format_id'))>
                    @error('letter_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="letter_type">Jenis surat</label>
                    <input class="form-control @error('letter_type') is-invalid @enderror" id="letter_type" name="letter_type" value="{{ old('letter_type', $letter->letter_type) }}" maxlength="150" placeholder="Contoh: Surat Keterangan Usaha" required>
                    @error('letter_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="resident_nik">NIK penduduk</label>
                    <input class="form-control @error('resident_nik') is-invalid @enderror" id="resident_nik" name="resident_nik" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" value="{{ old('resident_nik', $letter->resident?->nik) }}" required>
                    @error('resident_nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small class="form-hint">Masukkan NIK yang terdaftar pada data penduduk.</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="letter_date">Tanggal surat</label>
                    <input class="form-control @error('letter_date') is-invalid @enderror" id="letter_date" name="letter_date" type="date" value="{{ old('letter_date', $letter->letter_date?->format('Y-m-d') ?? now()->toDateString()) }}" required>
                    @error('letter_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label required" for="subject">Keperluan</label>
                    <input class="form-control @error('subject') is-invalid @enderror" id="subject" name="subject" value="{{ old('subject', $letter->subject) }}" maxlength="255" required>
                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label required" for="body">Isi surat</label>
                    <textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body" data-letter-body rows="12" maxlength="20000" @required($editing || ! old('letter_format_id'))>{{ old('body', $letter->body) }}</textarea>
                    @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @unless ($editing)
                    @foreach ($formats as $format)
                        <fieldset class="col-12" data-letter-fields="{{ $format->id }}" disabled>
                            <legend class="form-label">{{ $format->name }} · kolom format</legend>
                            @forelse ($format->form_fields ?? [] as $field)
                                <div class="mb-3">
                                    <label class="form-label {{ ($field['required'] ?? false) ? 'required' : '' }}" for="letter-field-{{ $format->id }}-{{ $field['key'] }}">{{ $field['label'] }}</label>
                                    @if (($field['type'] ?? 'text') === 'textarea')
                                        <textarea class="form-control" id="letter-field-{{ $format->id }}-{{ $field['key'] }}" name="form_data[{{ $field['key'] }}]" rows="3" maxlength="5000" @required($field['required'] ?? false)>{{ old('form_data.'.$field['key']) }}</textarea>
                                    @else
                                        <input class="form-control" id="letter-field-{{ $format->id }}-{{ $field['key'] }}" name="form_data[{{ $field['key'] }}]" type="{{ in_array($field['type'] ?? 'text', ['date', 'number'], true) ? $field['type'] : 'text' }}" maxlength="5000" value="{{ old('form_data.'.$field['key']) }}" @required($field['required'] ?? false)>
                                    @endif
                                </div>
                            @empty
                                <p class="text-secondary">Format ini tidak memerlukan kolom tambahan.</p>
                            @endforelse
                        </fieldset>
                    @endforeach
                @endunless
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="{{ $editing ? $adminPath.'/surat/'.$letter->id : $adminPath.'/surat' }}">Kembali</a>
            <button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan draf' : 'Buat draf' }}</button>
        </div>
    </form>
    @unless ($editing)
        <script>
            (() => {
                const selector = document.querySelector('[data-letter-format]');
                const number = document.querySelector('[data-letter-number]');
                const body = document.querySelector('[data-letter-body]');
                const type = document.querySelector('#letter_type');
                const groups = document.querySelectorAll('[data-letter-fields]');
                const updateFormatFields = () => {
                    const selected = selector.value;
                    const automatic = selected !== '';
                    number.disabled = automatic;
                    number.required = !automatic;
                    body.disabled = automatic;
                    body.required = !automatic;
                    groups.forEach((group) => {
                        group.disabled = group.dataset.letterFields !== selected;
                    });
                    if (automatic) {
                        type.value = selector.selectedOptions[0].dataset.formatName;
                    }
                };
                selector.addEventListener('change', updateFormatFields);
                updateFormatFields();
            })();
        </script>
    @endunless
@endsection
