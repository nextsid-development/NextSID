@extends('layouts.admin')

@section('title', 'Tulis Pesan')
@section('heading', 'Tulis Pesan')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <section class="card mb-3">
        <div class="card-header"><h2 class="card-title">Pilih pendaftar Layanan Mandiri</h2></div>
        <form method="GET" action="{{ $adminPath }}/kotak-pesan/tulis">
            <div class="card-body">
                <label class="form-label" for="resident-search">Cari nama atau NIK</label>
                <div class="input-group">
                    <input class="form-control" id="resident-search" name="search" value="{{ $search }}" placeholder="Nama atau NIK warga">
                    <button class="btn btn-outline-primary" type="submit">Cari</button>
                </div>
            </div>
        </form>
    </section>
    @if ($accounts->isNotEmpty())
        <section class="card">
            <div class="card-header"><h2 class="card-title">Kirim pesan kepada warga</h2></div>
            <form method="POST" action="{{ $adminPath }}/kotak-pesan">
                @csrf
                <div class="card-body">
                    <label class="form-label" for="message-account">Penerima</label>
                    <select class="form-select mb-3" id="message-account" name="account_id" required>
                        <option value="">Pilih warga</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected((string) old('account_id') === (string) $account->id)>
                                {{ $account->resident->nik }} — {{ $account->resident->name }}
                            </option>
                        @endforeach
                    </select>
                    <label class="form-label" for="message-subject">Subjek</label>
                    <input class="form-control mb-3" id="message-subject" name="subject" maxlength="160" value="{{ old('subject') }}" required>
                    <label class="form-label" for="message-body">Pesan</label>
                    <textarea class="form-control" id="message-body" name="body" rows="7" maxlength="5000" required>{{ old('body') }}</textarea>
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <a class="btn btn-outline-secondary" href="{{ $adminPath }}/kotak-pesan">Batal</a>
                    <button class="btn btn-primary" type="submit">Kirim Pesan</button>
                </div>
            </form>
        </section>
    @elseif ($search !== '')
        <div class="alert alert-info" role="status">Tidak ditemukan warga dengan akun Layanan Mandiri disetujui yang cocok.</div>
    @else
        <div class="alert alert-secondary" role="note">Cari nama atau NIK untuk memilih penerima pesan.</div>
    @endif
@endsection
