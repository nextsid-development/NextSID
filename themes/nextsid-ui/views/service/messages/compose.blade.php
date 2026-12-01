@extends('layouts.app')

@section('title', 'Tulis Pesan Layanan Mandiri')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-8">
            <div class="page-pretitle">Layanan warga</div>
            <h1 class="mb-3">Tulis Pesan</h1>
            <p class="text-secondary">Pesan akan diteruskan ke pemerintah desa. Pengiriman dibatasi satu pesan setiap 60 detik.</p>
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <form class="card" method="POST" action="{{ $servicePath }}/pesan">
                @csrf
                <div class="card-body">
                    <label class="form-label" for="message-subject">Subjek</label>
                    <input class="form-control mb-3" id="message-subject" name="subject" maxlength="160" value="{{ old('subject') }}" required>
                    <label class="form-label" for="message-body">Isi Pesan</label>
                    <textarea class="form-control" id="message-body" name="body" rows="8" maxlength="5000" required>{{ old('body') }}</textarea>
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <a class="btn btn-outline-secondary" href="{{ $servicePath }}/pesan-keluar">Batal</a>
                    <button class="btn btn-primary" type="submit">Kirim Pesan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
