@extends('layouts.app')

@section('title', 'Beranda Layanan Mandiri')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <div class="page-pretitle">Layanan warga</div>
                    <h1 class="mb-1">Halo, {{ $account->resident->name }}</h1>
                    <div class="text-secondary">{{ $village['name'] }}</div>
                </div>
                <form method="POST" action="{{ $servicePath }}/keluar">
                    @csrf
                    <button class="btn btn-outline-secondary" type="submit">Keluar</button>
                </form>
            </div>

            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif

            <div class="row row-cards mb-4">
                <div class="col-md-6">
                    <section class="card h-100">
                        <div class="card-header"><h2 class="card-title">Data akun</h2></div>
                        <dl class="card-body mb-0">
                            <dt class="text-secondary">Nama</dt><dd>{{ $account->resident->name }}</dd>
                            <dt class="text-secondary">NIK</dt><dd>{{ $account->resident->nik }}</dd>
                            <dt class="text-secondary">Nomor KK</dt><dd>{{ $account->resident->family?->kk_number ?? '—' }}</dd>
                            <dt class="text-secondary">Email</dt><dd>{{ $account->email }}</dd>
                        </dl>
                    </section>
                </div>
                <div class="col-md-6">
                    <section class="card h-100">
                        <div class="card-header"><h2 class="card-title">Keamanan akun</h2></div>
                        <form method="POST" action="{{ $servicePath }}/ganti-pin">
                            @csrf
                            <div class="card-body">
                                <label class="form-label" for="current-pin">PIN saat ini</label>
                                <input class="form-control mb-3" id="current-pin" name="current_pin" type="password" inputmode="numeric" maxlength="6" autocomplete="current-password" required>
                                <label class="form-label" for="new-pin">PIN baru</label>
                                <input class="form-control mb-3" id="new-pin" name="pin" type="password" inputmode="numeric" maxlength="6" autocomplete="new-password" required>
                                <label class="form-label" for="new-pin-confirmation">Ulangi PIN baru</label>
                                <input class="form-control" id="new-pin-confirmation" name="pin_confirmation" type="password" inputmode="numeric" maxlength="6" autocomplete="new-password" required>
                            </div>
                            <div class="card-footer text-end"><button class="btn btn-outline-primary" type="submit">Ubah PIN</button></div>
                        </form>
                    </section>
                </div>
            </div>
            <section class="card mb-4">
                <div class="card-header"><h2 class="card-title">Dokumen Pribadi</h2></div>
                <div class="card-body">
                    <p class="text-secondary">Simpan salinan dokumen secara privat untuk digunakan pada layanan desa.</p>
                    <a class="btn btn-outline-primary" href="{{ $servicePath }}/dokumen">Kelola Dokumen</a>
                </div>
            </section>
            <section class="card mb-4">
                <div class="card-header"><h2 class="card-title">Permohonan Surat</h2></div>
                <div class="card-body">
                    <p class="text-secondary">Ajukan surat desa, lengkapi persyaratan, dan pantau proses pemeriksaannya.</p>
                    <div class="btn-list">
                        <a class="btn btn-primary" href="{{ $servicePath }}/permohonan/buat">Buat permohonan</a>
                        <a class="btn btn-outline-primary" href="{{ $servicePath }}/permohonan">
                            Riwayat permohonan
                            @if ($openRequests > 0)<span class="badge bg-yellow-lt ms-1">{{ $openRequests }} diproses</span>@endif
                        </a>
                    </div>
                </div>
            </section>
            <section class="card mb-4">
                <div class="card-header"><h2 class="card-title">Kotak Pesan</h2></div>
                <div class="card-body d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-primary" href="{{ $servicePath }}/pesan-masuk">
                        Pesan Masuk
                        @if ($unreadMessages > 0)
                            <span class="badge bg-yellow-lt ms-1">{{ $unreadMessages }} belum dibaca</span>
                        @endif
                    </a>
                    <a class="btn btn-outline-primary" href="{{ $servicePath }}/pesan-keluar">Pesan Keluar</a>
                    <a class="btn btn-primary" href="{{ $servicePath }}/pesan/tulis">Tulis Pesan</a>
                </div>
            </section>
        </div>
    </div>
@endsection
