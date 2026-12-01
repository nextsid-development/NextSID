@extends('layouts.admin')

@section('title', 'Ubah identitas desa')
@section('heading', 'Ubah identitas desa')

@section('content')
    @php
        $administrativeTerm = $village['administrative_term'] ?? 'Desa';
        $generalFields = [
            ['name' => 'village_name', 'label' => 'Nama wilayah', 'type' => 'text', 'required' => true],
            ['name' => 'administrative_term', 'label' => 'Sebutan wilayah (Desa, Nagari, Gampong, dan lainnya)', 'type' => 'text', 'required' => true],
            ['name' => 'subdivision_term', 'label' => 'Sebutan wilayah kecil (Dusun, Korong, Luak, dan lainnya)', 'type' => 'text', 'required' => true],
            ['name' => 'village_code', 'label' => 'Kode desa', 'type' => 'text'],
            ['name' => 'bps_code', 'label' => 'Kode BPS', 'type' => 'text'],
            ['name' => 'postal_code', 'label' => 'Kode pos', 'type' => 'text', 'inputmode' => 'numeric', 'maxlength' => 5],
            ['name' => 'head_name', 'label' => 'Nama kepala '.mb_strtolower($administrativeTerm), 'type' => 'text'],
            ['name' => 'head_nip', 'label' => 'NIP kepala '.mb_strtolower($administrativeTerm), 'type' => 'text'],
            ['name' => 'office_address', 'label' => 'Alamat kantor', 'type' => 'textarea'],
            ['name' => 'email', 'label' => 'Email desa', 'type' => 'email'],
            ['name' => 'phone', 'label' => 'Telepon desa', 'type' => 'text'],
            ['name' => 'mobile', 'label' => 'Ponsel / WhatsApp desa', 'type' => 'text'],
            ['name' => 'website', 'label' => 'Website desa', 'type' => 'text'],
            ['name' => 'district_name', 'label' => 'Nama kecamatan', 'type' => 'text'],
            ['name' => 'district_code', 'label' => 'Kode kecamatan', 'type' => 'text'],
            ['name' => 'district_head_name', 'label' => 'Nama camat', 'type' => 'text'],
            ['name' => 'district_head_nip', 'label' => 'NIP camat', 'type' => 'text'],
            ['name' => 'regency_name', 'label' => 'Nama kabupaten', 'type' => 'text'],
            ['name' => 'regency_code', 'label' => 'Kode kabupaten', 'type' => 'text'],
            ['name' => 'province_name', 'label' => 'Nama provinsi', 'type' => 'text'],
            ['name' => 'province_code', 'label' => 'Kode provinsi', 'type' => 'text'],
            ['name' => 'notification_contact_name', 'label' => 'Nama kontak pemberitahuan', 'type' => 'text'],
            ['name' => 'notification_contact_phone', 'label' => 'Nomor kontak pemberitahuan', 'type' => 'text'],
            ['name' => 'notification_contact_role', 'label' => 'Jabatan kontak pemberitahuan', 'type' => 'text'],
        ];
        $profileFields = [
            'ecology_land_type' => 'Jenis tanah',
            'ecology_topography' => 'Topografi',
            'natural_resources' => 'Sumber daya alam',
            'flora_fauna' => 'Flora dan fauna',
            'disaster_risk' => 'Kerawanan bencana',
            'local_wisdom' => 'Kearifan lokal',
            'internet_network_type' => 'Jenis jaringan',
            'internet_provider' => 'Penyedia internet',
            'internet_coverage' => 'Cakupan wilayah',
            'internet_speed' => 'Kecepatan internet',
            'public_internet_access' => 'Akses publik',
            'indigenous_territory' => 'Wilayah adat',
            'indigenous_rules' => 'Peraturan adat',
        ];
        $uploads = [
            ['name' => 'logo', 'column' => 'logo_path', 'label' => 'Lambang desa', 'accept' => 'image/jpeg,image/png,image/webp', 'type' => 'image'],
            ['name' => 'office_photo', 'column' => 'office_photo_path', 'label' => 'Foto kantor desa', 'accept' => 'image/jpeg,image/png,image/webp', 'type' => 'image'],
            ['name' => 'indigenous_structure', 'column' => 'indigenous_structure_path', 'label' => 'Dokumen struktur adat', 'accept' => 'image/jpeg,image/png,image/webp', 'type' => 'image'],
            ['name' => 'indigenous_regulation_document', 'column' => 'indigenous_regulation_document_path', 'label' => 'Dokumen regulasi desa adat', 'accept' => 'application/pdf', 'type' => 'document'],
        ];
    @endphp

    <form class="card" method="POST" action="{{ $adminPath }}/identitas-desa" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card-header">
            <h2 class="card-title">Data desa dan profil</h2>
        </div>
        <div class="card-body">
            <ul class="nav nav-tabs mb-4" role="tablist" aria-label="Bagian identitas desa">
                <li class="nav-item" role="presentation">
                    <a class="nav-link active" href="#identity-general" role="tab" aria-controls="identity-general" aria-selected="true" data-identity-tab>Umum</a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link" href="#identity-profile" role="tab" aria-controls="identity-profile" aria-selected="false" data-identity-tab>Profil</a>
                </li>
            </ul>

            <section id="identity-general" data-identity-panel>
                <div class="alert alert-info" role="note">Nama dan sebutan wilayah di sini hanya mengubah identitas tampilan. Domain, slug folder, dan nama database tetap dikelola di konfigurasi tenant.</div>
                <div class="row g-3">
                    @foreach ($generalFields as $field)
                        <div class="{{ $field['name'] === 'office_address' ? 'col-12' : 'col-md-6' }}">
                            <label class="form-label {{ $field['required'] ?? false ? 'required' : '' }}" for="{{ $field['name'] }}">{{ $field['label'] }}</label>
                            @if ($field['type'] === 'textarea')
                                <textarea class="form-control @error($field['name']) is-invalid @enderror" id="{{ $field['name'] }}" name="{{ $field['name'] }}" rows="3" maxlength="2000">{{ old($field['name'], $identity->{$field['name']}) }}</textarea>
                            @else
                                <input class="form-control @error($field['name']) is-invalid @enderror" id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}" value="{{ old($field['name'], $identity->{$field['name']}) }}" @if (isset($field['inputmode'])) inputmode="{{ $field['inputmode'] }}" @endif @if (isset($field['maxlength'])) maxlength="{{ $field['maxlength'] }}" @endif @if ($field['required'] ?? false) required @endif>
                            @endif
                            @error($field['name'])<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
                <hr class="my-4">
                <h3 class="h4">Lambang dan kantor {{ strtolower($administrativeTerm) }}</h3>
                <div class="row g-3">
                    @foreach (array_slice($uploads, 0, 2) as $upload)
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $upload['name'] }}">{{ $upload['label'] }}</label>
                            @if ($identity->{$upload['column']})
                                <div class="mb-2">
                                    <img class="identity-upload-preview" src="{{ asset('storage/'.$identity->{$upload['column']}) }}" alt="{{ $upload['label'] }} saat ini">
                                </div>
                            @endif
                            <input class="form-control @error($upload['name']) is-invalid @enderror" id="{{ $upload['name'] }}" name="{{ $upload['name'] }}" type="file" accept="{{ $upload['accept'] }}">
                            @error($upload['name'])<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($identity->{$upload['column']})
                                <label class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="remove_{{ $upload['name'] }}" value="1" @checked(old('remove_'.$upload['name']))>
                                    <span class="form-check-label">Hapus berkas saat ini</span>
                                </label>
                            @endif
                        </div>
                    @endforeach
                </div>
                <hr class="my-4">
                <h3 class="h4">Media sosial</h3>
                <p class="text-secondary">Opsional. Isi tautan yang digunakan; ikon akan ditampilkan di bagian bawah identitas desa pada footer.</p>
                <div class="row g-3">
                    @foreach ($socialPlatforms as $key => $label)
                        <div class="col-md-6">
                            <label class="form-label" for="social_url_{{ $key }}">{{ $label }}</label>
                            <input class="form-control @error('social_urls.'.$key) is-invalid @enderror" id="social_url_{{ $key }}" name="social_urls[{{ $key }}]" type="url" value="{{ old('social_urls.'.$key, $socialUrls[$key] ?? '') }}" placeholder="https://">
                            @error('social_urls.'.$key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <section id="identity-profile" data-identity-panel hidden>
                <div class="alert alert-info" role="note">Profil desa berisi informasi publik tentang ekologi, akses internet, dan status adat. Isi sesuai kondisi desa.</div>
                <div class="row g-3">
                    @foreach ($profileFields as $field => $label)
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                            <textarea class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" rows="3" maxlength="5000">{{ old($field, $identity->$field) }}</textarea>
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    <div class="col-md-6">
                        <label class="form-label" for="village_status">Status desa</label>
                        <select class="form-select @error('village_status') is-invalid @enderror" id="village_status" name="village_status">
                            <option value="">Pilih status</option>
                            <option value="Adat" @selected(old('village_status', $identity->village_status) === 'Adat')>Adat</option>
                            <option value="Bukan Adat" @selected(old('village_status', $identity->village_status) === 'Bukan Adat')>Bukan adat</option>
                        </select>
                        @error('village_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="indigenous_organization">Lembaga adat</label>
                        <input class="form-control @error('indigenous_organization') is-invalid @enderror" id="indigenous_organization" name="indigenous_organization" value="{{ old('indigenous_organization', $identity->indigenous_organization) }}" maxlength="150">
                        @error('indigenous_organization')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="indigenous_regulation">Regulasi penetapan desa adat</label>
                        <input class="form-control @error('indigenous_regulation') is-invalid @enderror" id="indigenous_regulation" name="indigenous_regulation" value="{{ old('indigenous_regulation', $identity->indigenous_regulation) }}" maxlength="255">
                        @error('indigenous_regulation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @foreach (array_slice($uploads, 2) as $upload)
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $upload['name'] }}">{{ $upload['label'] }}</label>
                            @if ($identity->{$upload['column']})
                                <div class="mb-2">
                                    @if ($upload['type'] === 'image')
                                        <img class="identity-upload-preview" src="{{ asset('storage/'.$identity->{$upload['column']}) }}" alt="{{ $upload['label'] }} saat ini">
                                    @else
                                        <a href="{{ asset('storage/'.$identity->{$upload['column']}) }}" target="_blank" rel="noopener">Lihat dokumen saat ini</a>
                                    @endif
                                </div>
                            @endif
                            <input class="form-control @error($upload['name']) is-invalid @enderror" id="{{ $upload['name'] }}" name="{{ $upload['name'] }}" type="file" accept="{{ $upload['accept'] }}">
                            @error($upload['name'])<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if ($identity->{$upload['column']})
                                <label class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="remove_{{ $upload['name'] }}" value="1" @checked(old('remove_'.$upload['name']))>
                                    <span class="form-check-label">Hapus berkas saat ini</span>
                                </label>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="{{ $adminPath }}/identitas-desa">Kembali</a>
            <button class="btn btn-primary" type="submit">Simpan identitas</button>
        </div>
    </form>
@endsection
