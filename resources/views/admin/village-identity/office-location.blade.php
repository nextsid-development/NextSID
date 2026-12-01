@extends('layouts.admin')

@section('title', 'Lokasi Kantor Desa')
@section('heading', 'Lokasi Kantor Desa')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <form method="POST" action="{{ $adminPath }}/identitas-desa/lokasi-kantor">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-body">
                <p class="text-secondary">Klik peta atau geser penanda untuk menentukan lokasi kantor. Koordinat dan zoom juga dapat diisi langsung.</p>
                <div class="nextsid-map nextsid-map-location mb-3"
                    data-map-config="{{ json_encode($mapConfig, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                    data-map-mode="office"
                    aria-label="Pilih lokasi kantor desa pada peta"
                    role="application"></div>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label" for="office_latitude">Latitude</label>
                        <input class="form-control @error('office_latitude') is-invalid @enderror" id="office_latitude" name="office_latitude" type="number" step="any" min="-85" max="85" value="{{ old('office_latitude', $identity->office_latitude ?? $mapConfig['latitude']) }}" required>
                        @error('office_latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="office_longitude">Longitude</label>
                        <input class="form-control @error('office_longitude') is-invalid @enderror" id="office_longitude" name="office_longitude" type="number" step="any" min="-180" max="180" value="{{ old('office_longitude', $identity->office_longitude ?? $mapConfig['longitude']) }}" required>
                        @error('office_longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="zoom">Zoom</label>
                        <input class="form-control @error('zoom') is-invalid @enderror" id="zoom" name="zoom" type="number" min="3" max="20" value="{{ old('zoom', $mapConfig['zoom']) }}" required>
                        @error('zoom') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/identitas-desa">Kembali ke identitas desa</a>
                <div class="btn-list">
                    <button class="btn btn-outline-primary" type="button" data-map-geolocate>Gunakan lokasi perangkat</button>
                    <button class="btn btn-primary" type="submit">Simpan lokasi kantor</button>
                </div>
            </div>
        </div>
    </form>
@endsection
