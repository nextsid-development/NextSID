@extends('layouts.admin')

@section('title', 'Pengaturan Aplikasi')
@section('heading', 'Pengaturan Aplikasi')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <section class="card">
        <div class="card-header"><h2 class="card-title">Akses portal publik</h2></div>
        <form method="POST" action="{{ $adminPath }}/aplikasi">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="alert alert-info" role="note">
                    Pengaturan ini hanya menghentikan halaman publik desa. Login dan seluruh halaman admin tetap dapat digunakan.
                </div>
                <div class="mb-3">
                    <label class="form-check">
                        <input type="hidden" name="public_site_enabled" value="0">
                        <input class="form-check-input" type="checkbox" name="public_site_enabled" value="1" @checked(old('public_site_enabled', $setting->public_site_enabled))>
                        <span class="form-check-label">Portal publik aktif</span>
                    </label>
                    @error('public_site_enabled')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="maintenance_message">Pesan saat portal dinonaktifkan</label>
                    <textarea class="form-control @error('maintenance_message') is-invalid @enderror" id="maintenance_message" name="maintenance_message" rows="3" maxlength="1000">{{ old('maintenance_message', $setting->maintenance_message) }}</textarea>
                    @error('maintenance_message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-hint">Pesan ditampilkan pada halaman publik dengan status HTTP 503. Maksimal 1.000 karakter.</div>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary" type="submit">Simpan pengaturan</button>
            </div>
        </form>
    </section>
@endsection
