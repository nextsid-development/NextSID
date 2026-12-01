@extends('layouts.admin')

@section('title', $type ? 'Ubah Jenis Layanan Surat' : 'Tambah Jenis Layanan Surat')
@section('heading', $type ? 'Ubah Jenis Layanan Surat' : 'Tambah Jenis Layanan Surat')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <section class="card">
        <form method="POST" action="{{ $adminPath }}/jenis-layanan-surat{{ $type ? '/'.$type->id : '' }}">
            @csrf
            @if ($type)@method('PUT')@endif
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="service-name">Nama layanan/surat</label>
                    <input class="form-control" id="service-name" name="name" value="{{ old('name', $type?->name) }}" maxlength="160" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="service-description">Keterangan</label>
                    <textarea class="form-control" id="service-description" name="description" rows="3" maxlength="2000">{{ old('description', $type?->description) }}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="required-documents">Persyaratan dokumen</label>
                    <textarea class="form-control" id="required-documents" name="required_documents" rows="5" maxlength="4000" aria-describedby="requirements-help">{{ old('required_documents', $requiredDocuments) }}</textarea>
                    <div class="form-hint" id="requirements-help">Satu persyaratan per baris, maksimal 20. Nama di sini harus sama dengan jenis dokumen yang warga simpan pada Dokumen Pribadi. Kosongkan jika tidak ada dokumen.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label required" for="letter-format">Format surat yang diterbitkan</label>
                    <select class="form-select" id="letter-format" name="letter_format_id" required>
                        <option value="">Pilih format surat</option>
                        @foreach ($formats as $format)
                            <option value="{{ $format->id }}" @selected((string) old('letter_format_id', $type?->letter_format_id) === (string) $format->id)>{{ $format->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-hint">Format ini menjadi sumber template dan pola nomor otomatis saat operator meneruskan permohonan ke tahap tanda tangan.</div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required" for="sort-order">Urutan</label>
                        <input class="form-control" id="sort-order" name="sort_order" type="number" min="0" max="65535" value="{{ old('sort_order', $type?->sort_order ?? 0) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="type-status">Status</label>
                        <select class="form-select" id="type-status" name="is_active" required>
                            <option value="1" @selected((string) old('is_active', $type?->is_active ?? true) === '1')>Aktif</option>
                            <option value="0" @selected((string) old('is_active', $type?->is_active ?? true) === '0')>Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/jenis-layanan-surat">Kembali</a>
                <button class="btn btn-primary" type="submit">Simpan</button>
            </div>
        </form>
    </section>
@endsection
