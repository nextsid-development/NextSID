@extends('layouts.admin')

@section('title', 'Impor data penduduk')
@section('heading', 'Impor data penduduk')

@section('content')
    @error('import')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <form class="card" method="POST" action="{{ $adminPath }}/penduduk/impor" enctype="multipart/form-data">
        @csrf
        <div class="card-header">
            <h2 class="card-title">Berkas Excel OpenSID</h2>
        </div>
        <div class="card-body">
            <p class="text-secondary">
                Unggah berkas XLSX atau XLSM dengan lembar <strong>Data Penduduk</strong> dan susunan kolom OpenSID Umum 2607.0.1.
                Data wilayah dan keluarga yang belum tersedia akan dibuat saat impor.
            </p>
            <div class="mb-3">
                <label class="form-label required" for="file">Berkas Excel</label>
                <input class="form-control @error('file') is-invalid @enderror" id="file" name="file" type="file" accept=".xlsx,.xlsm" required>
                @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <small class="form-hint">Ukuran maksimum 50 MB. NIK dan nomor KK harus tersimpan sebagai teks agar digitnya tidak berubah.</small>
            </div>
            <div class="alert alert-warning mb-0" role="note">
                Impor tidak menghapus data. NIK yang sudah ada akan diperbarui; jika ada baris atau kolom yang tidak valid, seluruh impor dibatalkan tanpa menyimpan perubahan.
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="{{ $adminPath }}/penduduk">Kembali</a>
            <button class="btn btn-primary" type="submit">Impor data</button>
        </div>
    </form>
@endsection
