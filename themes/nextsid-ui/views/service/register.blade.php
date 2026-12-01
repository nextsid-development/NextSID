@extends('layouts.app')

@section('title', 'Pendaftaran Layanan Mandiri')
@section('description', 'Daftarkan akun Layanan Mandiri untuk warga '.$village['name'].'.')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-8 col-xl-7">
            <div class="page-pretitle">Layanan warga</div>
            <h1 class="mb-3">Pendaftaran Layanan Mandiri</h1>
            <p class="text-secondary">Data harus sesuai dengan biodata penduduk dan kartu keluarga yang tercatat di {{ $village['name'] }}. Akun dapat digunakan setelah diperiksa dan disetujui administrator desa.</p>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="card" method="POST" action="{{ $servicePath }}/daftar" enctype="multipart/form-data">
                @csrf
                <div class="card-header"><h2 class="card-title">Cocokkan data penduduk</h2></div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="resident-name">Nama lengkap</label>
                        <input class="form-control" id="resident-name" name="name" value="{{ old('name') }}" autocomplete="name" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="resident-birth-date">Tanggal lahir</label>
                        <input class="form-control" id="resident-birth-date" name="birth_date" type="date" value="{{ old('birth_date') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="resident-nik">NIK</label>
                        <input class="form-control" id="resident-nik" name="nik" inputmode="numeric" minlength="16" maxlength="16" value="{{ old('nik') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="resident-kk">Nomor KK</label>
                        <input class="form-control" id="resident-kk" name="kk_number" inputmode="numeric" minlength="16" maxlength="16" value="{{ old('kk_number') }}" required>
                    </div>
                    <div class="col-12"><hr class="my-1"><h3 class="h3 mb-0">Kontak dan PIN</h3></div>
                    <div class="col-md-6">
                        <label class="form-label" for="resident-email">Email</label>
                        <input class="form-control" id="resident-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="resident-telegram">ID Telegram</label>
                        <input class="form-control" id="resident-telegram" name="telegram_id" inputmode="numeric" value="{{ old('telegram_id') }}" required>
                        <div class="form-hint">Masukkan ID Telegram berupa angka. Notifikasi Telegram belum dikirim otomatis.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="resident-pin">PIN 6 angka</label>
                        <input class="form-control" id="resident-pin" name="pin" type="password" inputmode="numeric" minlength="6" maxlength="6" autocomplete="new-password" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="resident-pin-confirmation">Ulangi PIN</label>
                        <input class="form-control" id="resident-pin-confirmation" name="pin_confirmation" type="password" inputmode="numeric" minlength="6" maxlength="6" autocomplete="new-password" required>
                    </div>
                    <div class="col-12"><hr class="my-1"><h3 class="h3 mb-0">Bukti identitas</h3></div>
                    <div class="col-md-4">
                        <label class="form-label" for="resident-ktp">Foto/scan KTP</label>
                        <input class="form-control" id="resident-ktp" name="scan_ktp" type="file" accept="image/jpeg,image/png" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="resident-kk-scan">Foto/scan KK</label>
                        <input class="form-control" id="resident-kk-scan" name="scan_kk" type="file" accept="image/jpeg,image/png" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="resident-selfie">Foto diri</label>
                        <input class="form-control" id="resident-selfie" name="selfie" type="file" accept="image/jpeg,image/png" required>
                    </div>
                    <div class="col-12 form-hint">Berkas gambar JPG/PNG maksimal 1 MB per berkas. Berkas hanya dapat dibuka administrator yang berwenang.</div>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <a href="{{ $servicePath }}/masuk">Sudah punya akun?</a>
                    <button class="btn btn-primary" type="submit">Kirim pendaftaran</button>
                </div>
            </form>
        </div>
    </div>
@endsection
