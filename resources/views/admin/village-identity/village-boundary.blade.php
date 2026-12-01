@extends('layouts.admin')

@section('title', 'Peta Wilayah Desa')
@section('heading', 'Peta Wilayah Desa')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @php
        $boundary = $identity->boundary_geojson;
        $boundaryJson = old('boundary_geojson', $boundary ? json_encode($boundary) : '');
        $initialBoundary = filled($boundaryJson) ? json_decode($boundaryJson, true) : null;
    @endphp
    <form method="POST" action="{{ $adminPath }}/identitas-desa/peta-wilayah">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-body">
                <p class="text-secondary">Gambar batas wilayah dengan alat poligon. Geser titik untuk menyunting, gunakan warna untuk area dan garis batas, lalu simpan.</p>
                <div class="nextsid-map nextsid-map-boundary mb-3"
                    data-map-config="{{ json_encode($mapConfig, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                    data-map-mode="boundary"
                    data-map-boundary="{{ json_encode($initialBoundary, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                    data-fill-color="{{ old('boundary_fill_color', $identity->boundary_fill_color ?: '#e7f2ff') }}"
                    data-border-color="{{ old('boundary_border_color', $identity->boundary_border_color ?: '#206bc4') }}"
                    aria-label="Gambar batas wilayah desa pada peta"
                    role="application"></div>
                <input type="hidden" name="boundary_geojson" value="{{ $boundaryJson }}">
                @error('boundary_geojson') <div class="text-danger small mb-3">{{ $message }}</div> @enderror
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="boundary_fill_color">Warna area</label>
                        <input class="form-control form-control-color @error('boundary_fill_color') is-invalid @enderror" id="boundary_fill_color" name="boundary_fill_color" type="color" value="{{ old('boundary_fill_color', $identity->boundary_fill_color ?: '#e7f2ff') }}">
                        @error('boundary_fill_color') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="boundary_border_color">Warna pinggiran</label>
                        <input class="form-control form-control-color @error('boundary_border_color') is-invalid @enderror" id="boundary_border_color" name="boundary_border_color" type="color" value="{{ old('boundary_border_color', $identity->boundary_border_color ?: '#206bc4') }}">
                        @error('boundary_border_color') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between gap-2 flex-wrap">
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/identitas-desa">Kembali ke identitas desa</a>
                <div class="btn-list">
                    <button class="btn btn-outline-danger" type="button" data-clear-boundary>Kosongkan gambar</button>
                    <button class="btn btn-primary" type="submit">Simpan peta wilayah</button>
                </div>
            </div>
        </div>
    </form>
    @if ($identity->exists && $identity->boundary_geojson)
        <form class="mt-3" method="POST" action="{{ $adminPath }}/identitas-desa/peta-wilayah" onsubmit="return confirm('Kosongkan batas wilayah desa yang tersimpan?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger" type="submit">Hapus batas tersimpan</button>
        </form>
    @endif
@endsection
