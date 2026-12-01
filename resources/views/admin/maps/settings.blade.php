@extends('layouts.admin')

@section('title', 'Pengaturan peta')
@section('heading', 'Pengaturan peta')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Penyedia dan jenis peta</h2>
        </div>
        <form method="POST" action="{{ $adminPath }}/pemetaan/pengaturan">
            @csrf
            @method('PUT')
            <div class="card-body">
                <p class="text-secondary">
                    Pilih OpenStreetMap atau salah satu gaya Mapbox. Gaya Mapbox memerlukan public access token yang akan digunakan browser saat meminta tile; batasi token pada domain desa dan scope peta minimum.
                </p>
                @if (in_array((string) ($settings->map_type ?? '1'), ['3', '4', '5'], true) && blank($settings->mapbox_token))
                    <div class="alert alert-warning" role="status">
                        Jenis peta saat ini menggunakan Mapbox, tetapi token belum tersimpan. Peta publik akan beralih sementara ke OpenStreetMap sampai token disimpan di sini.
                    </div>
                @endif
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="map_type">Jenis peta</label>
                        <select class="form-select @error('map_type') is-invalid @enderror" id="map_type" name="map_type" required>
                            <option value="1" @selected(old('map_type', $settings->map_type ?? '1') === '1')>OpenStreetMap</option>
                            <option value="2" @selected(old('map_type', $settings->map_type ?? '1') === '2')>OpenStreetMap H.O.T.</option>
                            <option value="3" @selected(old('map_type', $settings->map_type ?? '1') === '3')>Mapbox Streets</option>
                            <option value="4" @selected(old('map_type', $settings->map_type ?? '1') === '4')>Mapbox Satellite</option>
                            <option value="5" @selected(old('map_type', $settings->map_type ?? '1') === '5')>Mapbox Satellite-Street</option>
                        </select>
                        @error('map_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="mapbox_token">Mapbox public access token</label>
                        <input class="form-control @error('mapbox_token') is-invalid @enderror" id="mapbox_token" name="mapbox_token" type="password" autocomplete="new-password" placeholder="{{ filled($settings->mapbox_token) ? 'Token tersimpan — kosongkan untuk mempertahankan' : 'Masukkan public access token' }}">
                        @error('mapbox_token') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        @if (filled($settings->mapbox_token))
                            <div class="form-hint">Token tersimpan terenkripsi di database desa.</div>
                            <label class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_mapbox_token" value="1" @checked(old('remove_mapbox_token'))>
                                <span class="form-check-label">Hapus token tersimpan</span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center gap-3 flex-wrap">
                <span class="text-secondary small">Mapbox memakai tile 512 px untuk tampilan layar tajam. Resolusi sumber tetap mengikuti layanan Mapbox.</span>
                <button class="btn btn-primary" type="submit">Simpan pengaturan peta</button>
            </div>
        </form>
    </div>
@endsection
