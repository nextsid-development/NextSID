@extends('layouts.admin')

@section('title', ($feature->exists ? 'Ubah ' : 'Tambah ').$typeLabel)
@section('heading', ($feature->exists ? 'Ubah ' : 'Tambah ').$typeLabel)

@section('content')
    @php
        $initialGeometry = old('geometry') ? json_decode(old('geometry'), true) : $feature->geometry;
    @endphp
    <form method="POST" action="{{ $feature->exists ? $adminPath.'/pemetaan/'.$type.'/'.$feature->id : $adminPath.'/pemetaan/'.$type }}">
        @csrf
        @if ($feature->exists) @method('PUT') @endif
        <div class="card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-4">
                        <label class="form-label" for="name">Nama</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $feature->name) }}" maxlength="150" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <label class="form-label mt-3" for="description">Deskripsi</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="5" maxlength="5000">{{ old('description', $feature->description) }}</textarea>
                        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <input type="hidden" name="geometry" value="{{ old('geometry', $feature->geometry ? json_encode($feature->geometry) : '') }}">
                        @error('geometry') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                        <div class="form-hint mt-3">Gunakan kontrol gambar pada peta. Simpan satu titik, garis, atau poligon per data.</div>
                    </div>
                    <div class="col-lg-8">
                        <div class="nextsid-map nextsid-map-draw" data-map-config="{{ json_encode($mapConfig, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}" data-map-geometry="{{ json_encode($initialGeometry, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}" data-map-type="{{ $type }}" aria-label="Gambar geometri {{ strtolower($typeLabel) }}" role="application"></div>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/pemetaan/{{ $type }}">Kembali</a>
                <button class="btn btn-primary" type="submit">Simpan {{ strtolower($typeLabel) }}</button>
            </div>
        </div>
    </form>
@endsection
