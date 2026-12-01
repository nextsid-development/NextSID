@extends('layouts.admin')

@section('title', 'Pengaturan widget aparatur')
@section('heading', 'Pengaturan widget aparatur')

@section('content')
    <section class="card">
        <div class="card-header"><h2 class="card-title">{{ $widget->title }}</h2></div>
        <form method="POST" action="{{ $adminPath }}/admin-web/widget/{{ $widget->id }}/settings">
            @csrf
            @method('PUT')
            <div class="card-body">
                <p class="text-secondary">Atur apakah nama dan jabatan perangkat ditampilkan bersama daftar aparatur desa.</p>
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="show_overlay" value="1" @checked(old('show_overlay', $widget->settings['show_overlay'] ?? true))>
                    <span class="form-check-label">Tampilkan nama dan jabatan</span>
                </label>
                <hr>
                <div class="row g-3">
                    <div class="col-md-6">
                        <input type="hidden" name="autoplay" value="0">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="autoplay" value="1" @checked(old('autoplay', $widget->settings['autoplay'] ?? true))>
                            <span class="form-check-label">Putar slider secara otomatis</span>
                        </label>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="interval_seconds">Jeda putar (detik)</label>
                        <input class="form-control @error('interval_seconds') is-invalid @enderror" id="interval_seconds" name="interval_seconds" type="number" min="3" max="30" value="{{ old('interval_seconds', $widget->settings['interval_seconds'] ?? 5) }}">
                        @error('interval_seconds') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/widget">Kembali</a>
            </div>
        </form>
    </section>
@endsection
