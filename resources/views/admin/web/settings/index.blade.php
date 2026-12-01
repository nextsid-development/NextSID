@extends('layouts.admin')

@section('title', 'Pengaturan Admin Web')
@section('heading', 'Pengaturan Admin Web')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <section class="card">
        <div class="card-header"><h2 class="card-title">Pengaturan halaman web</h2></div>
        <form method="POST" action="{{ $adminPath }}/admin-web/pengaturan" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label required" for="articles_per_page">Jumlah artikel per halaman</label>
                        <input
                            class="form-control @error('articles_per_page') is-invalid @enderror"
                            id="articles_per_page"
                            name="articles_per_page"
                            type="number"
                            min="1"
                            max="50"
                            value="{{ old('articles_per_page', $setting->articles_per_page) }}"
                            required
                        >
                        @error('articles_per_page')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-hint">Atur jumlah artikel yang ditampilkan pada setiap halaman. Nilai yang didukung: 1–50.</div>
                    </div>
                </div>
                <hr>
                <h3 class="h4">Hero dan pintasan SuperApp</h3>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label required" for="hero_enabled">Tampilkan hero</label>
                        <select class="form-select" id="hero_enabled" name="hero_enabled">
                            <option value="1" @selected((bool) old('hero_enabled', $setting->hero_enabled))>Ya</option>
                            <option value="0" @selected(! (bool) old('hero_enabled', $setting->hero_enabled))>Tidak</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label required" for="hero_mode">Mode hero</label>
                        <select class="form-select" id="hero_mode" name="hero_mode" required>
                            <option value="slider" @selected(old('hero_mode', $setting->hero_mode) === 'slider')>Slider gambar</option>
                            <option value="static" @selected(old('hero_mode', $setting->hero_mode) === 'static')>Gambar statis</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label required" for="quick_visible_count">Pintasan utama</label>
                        <input class="form-control" id="quick_visible_count" name="quick_visible_count" type="number" min="4" max="9" value="{{ old('quick_visible_count', min(9, max(4, $setting->quick_visible_count))) }}" required>
                        <div class="form-hint">Maksimal 9 pintasan tampil; tombol Semua menjadi ikon ke-10.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="hero_static_image">Gambar hero statis</label>
                        <input class="form-control" id="hero_static_image" name="hero_static_image" type="file" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>
                @if ($setting->hero_static_image_path)
                    <div class="mt-3">
                        <img src="{{ asset('storage/'.$setting->hero_static_image_path) }}" alt="Gambar hero statis" style="max-height: 180px" class="rounded border">
                    </div>
                @endif
                <div class="mt-4">
                    <label class="form-label">Pilih dan urutkan layanan SuperApp</label>
                    @php
                        $selectedShortcuts = old('quick_shortcuts', $setting->quick_shortcuts ?: array_keys($shortcuts));
                        $selectedShortcuts = is_array($selectedShortcuts) ? $selectedShortcuts : [];
                    @endphp
                    <div class="row g-2">
                        @foreach ($shortcuts as $key => $shortcut)
                            <div class="col-sm-6 col-lg-4">
                                <label class="form-check border rounded p-2 h-100">
                                    <input class="form-check-input" type="checkbox" name="quick_shortcuts[]" value="{{ $key }}" @checked(in_array($key, $selectedShortcuts, true))>
                                    <span class="form-check-label ms-1">{{ $shortcut['label'] }} <span class="text-secondary">— {{ $shortcut['subtitle'] }}</span></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary" type="submit">Simpan pengaturan</button>
            </div>
        </form>
    </section>
@endsection
