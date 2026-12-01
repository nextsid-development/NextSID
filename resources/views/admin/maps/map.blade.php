@extends('layouts.admin')

@section('title', 'Peta desa')
@section('heading', 'Peta desa')

@section('content')
    <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-3">
        <p class="text-secondary mb-0">Peta interaktif wilayah dan data spasial desa.</p>
        <a class="btn btn-outline-primary" href="{{ $adminPath }}/pemetaan/pengaturan">Pengaturan peta</a>
    </div>
    <div class="card">
        <div class="card-body p-0">
            <div class="nextsid-map" data-map-config="{{ json_encode($mapConfig, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}" data-map-features="{{ json_encode($features->map(fn ($feature) => ['name' => $feature->name, 'description' => $feature->description, 'type' => $feature->type, 'geometry' => $feature->geometry])->values(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}" data-map-boundary="{{ json_encode($boundary, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}" data-map-office="{{ json_encode($officeLocation, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}" aria-label="Peta interaktif {{ $village['name'] }}" role="application"></div>
        </div>
    </div>
    <div class="form-hint mt-2">Peta memakai tile dari penyedia terpilih. Data tile dapat dimuat dari layanan eksternal sesuai ketentuan penyedianya.</div>
@endsection
