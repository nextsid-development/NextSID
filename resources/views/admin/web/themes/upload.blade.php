@extends('layouts.admin')

@section('title', 'Unggah tema')
@section('heading', 'Unggah tema')

@section('content')
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Unggah paket tema</h2>
            <div class="card-actions">
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/tema">Kembali</a>
            </div>
        </div>
        <form method="POST" action="{{ $adminPath }}/admin-web/tema/unggah" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="mb-3">
                    <label class="form-label required" for="theme-file">File tema <code>.zip</code></label>
                    <input class="form-control @error('theme') is-invalid @enderror" id="theme-file" name="theme" type="file" accept=".zip,application/zip" required>
                    @error('theme')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-hint">Batas 50 MB. Paket wajib memiliki <code>theme.json</code> dengan kontrak <code>nextsid-theme/v1</code>, engine <code>safe-assets</code>, dan hanya berisi JSON/CSS/JS/gambar/font yang aman.</div>
                </div>
                <div class="alert alert-info mb-0">
                    Tema pihak ketiga tidak boleh mengeksekusi PHP atau Blade sembarang. Kompatibilitas ekonomi OpenSID dipertahankan melalui kontrak aset dan opsi, bukan kode server dari paket ZIP.
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/tema">Batal</a>
                <button class="btn btn-primary" type="submit">Unggah dan pindai</button>
            </div>
        </form>
    </section>
@endsection
