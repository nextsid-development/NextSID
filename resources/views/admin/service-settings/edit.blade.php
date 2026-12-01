@extends('layouts.admin')

@section('title', 'Pengaturan Layanan Mandiri')
@section('heading', 'Pengaturan Layanan Mandiri')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <section class="card">
        <div class="card-header"><h2 class="card-title">Pendaftaran akun warga</h2></div>
        <form method="POST" action="{{ $adminPath }}/pengaturan-layanan-mandiri">
            @csrf
            @method('PUT')
            <div class="card-body">
                <label class="form-label" for="registration-open">Status pendaftaran</label>
                <select class="form-select" id="registration-open" name="registration_open" required>
                    <option value="1" @selected($settings->registration_open)>Dibuka</option>
                    <option value="0" @selected(! $settings->registration_open)>Ditutup</option>
                </select>
                <div class="form-hint">Jika ditutup, halaman pendaftaran warga tidak dapat diakses. Akun yang telah disetujui tetap dapat masuk.</div>
            </div>
            <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary" type="submit">Simpan pengaturan</button></div>
        </form>
    </section>
@endsection
