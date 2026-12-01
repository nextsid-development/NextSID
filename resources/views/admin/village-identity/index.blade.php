@extends('layouts.admin')

@section('title', 'Identitas Desa')
@section('heading', 'Identitas Desa')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @php
        $administrativeTerm = $village['administrative_term'] ?? 'Desa';
        $generalFields = [
            'village_name' => 'Nama wilayah',
            'administrative_term' => 'Sebutan wilayah',
            'subdivision_term' => 'Sebutan wilayah kecil',
            'village_code' => 'Kode desa',
            'bps_code' => 'Kode BPS',
            'postal_code' => 'Kode pos',
            'head_name' => 'Kepala '.mb_strtolower($administrativeTerm),
            'head_nip' => 'NIP kepala '.mb_strtolower($administrativeTerm),
            'office_address' => 'Alamat kantor',
            'email' => 'Email',
            'phone' => 'Telepon',
            'mobile' => 'Ponsel / WhatsApp',
            'website' => 'Website',
            'district_name' => 'Nama kecamatan',
            'district_code' => 'Kode kecamatan',
            'district_head_name' => 'Nama camat',
            'district_head_nip' => 'NIP camat',
            'regency_name' => 'Nama kabupaten',
            'regency_code' => 'Kode kabupaten',
            'province_name' => 'Nama provinsi',
            'province_code' => 'Kode provinsi',
            'notification_contact_name' => 'Nama kontak pemberitahuan',
            'notification_contact_phone' => 'Nomor kontak pemberitahuan',
            'notification_contact_role' => 'Jabatan kontak pemberitahuan',
        ];
        $profileGroups = [
            'Ekologi' => [
                'ecology_land_type' => 'Jenis tanah',
                'ecology_topography' => 'Topografi',
                'natural_resources' => 'Sumber daya alam',
                'flora_fauna' => 'Flora dan fauna',
                'disaster_risk' => 'Kerawanan bencana',
                'local_wisdom' => 'Kearifan lokal',
            ],
            'Jaringan internet' => [
                'internet_network_type' => 'Jenis jaringan',
                'internet_provider' => 'Penyedia internet',
                'internet_coverage' => 'Cakupan wilayah',
                'internet_speed' => 'Kecepatan internet',
                'public_internet_access' => 'Akses publik',
            ],
            'Status dan adat' => [
                'indigenous_organization' => 'Lembaga adat',
                'indigenous_territory' => 'Wilayah adat',
                'indigenous_rules' => 'Peraturan adat',
                'indigenous_regulation' => 'Regulasi penetapan desa adat',
            ],
        ];
    @endphp

    <div class="row row-cards mb-3">
        <div class="col-md-4">
            <section class="card h-100">
                <div class="card-body text-center">
                    @if ($identity->logo_path)
                        <img class="village-identity-logo mb-3" src="{{ asset('storage/'.$identity->logo_path) }}" alt="Lambang {{ $identity->village_name }}">
                    @else
                        <span class="avatar avatar-xl bg-blue-lt mb-3">{{ mb_substr($identity->village_name, 0, 1) }}</span>
                    @endif
                    <h2 class="h3 mb-1">{{ $identity->village_name }}</h2>
                    <div class="text-secondary">{{ collect([$identity->district_name, $identity->regency_name, $identity->province_name])->filter()->join(' · ') ?: 'Wilayah administratif belum diisi' }}</div>
                    <a class="btn btn-primary mt-3" href="{{ $adminPath }}/identitas-desa/edit">Ubah identitas desa</a>
                </div>
            </section>
        </div>
        <div class="col-md-8">
            <section class="card h-100">
                <div class="card-header">
                    <h2 class="card-title">Informasi umum</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <tbody>
                            @foreach ($generalFields as $field => $label)
                                <tr>
                                    <th>{{ $label }}</th>
                                    <td>{{ $identity->$field ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($identity->updater)
                    <div class="card-footer text-secondary small">Terakhir diperbarui oleh {{ $identity->updater->name }} · {{ $identity->updated_at?->format('d-m-Y H:i') }}</div>
                @endif
            </section>
        </div>
    </div>

    <div class="row row-cards mb-3">
        <div class="col-md-6">
            <a class="card card-link h-100" href="{{ $adminPath }}/identitas-desa/lokasi-kantor">
                <div class="card-body">
                    <h2 class="h3 card-title">Lokasi Kantor Desa</h2>
                    <p class="text-secondary mb-0">Atur titik koordinat kantor desa pada peta.</p>
                </div>
            </a>
        </div>
        <div class="col-md-6">
            <a class="card card-link h-100" href="{{ $adminPath }}/identitas-desa/peta-wilayah">
                <div class="card-body">
                    <h2 class="h3 card-title">Peta Wilayah Desa</h2>
                    <p class="text-secondary mb-0">Gambar dan atur warna batas wilayah administrasi desa.</p>
                </div>
            </a>
        </div>
    </div>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Profil desa</h2>
        </div>
        <div class="card-body">
            @foreach ($profileGroups as $group => $fields)
                <h3 class="h4 mt-2">{{ $group }}</h3>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-vcenter">
                        <tbody>
                            @foreach ($fields as $field => $label)
                                <tr>
                                    <th class="w-25">{{ $label }}</th>
                                    <td>{{ $identity->$field ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
            <div class="row g-3">
                <div class="col-md-6"><strong>Status desa:</strong> {{ $identity->village_status ?: '—' }}</div>
                @if ($identity->indigenous_structure_path)
                    <div class="col-md-6"><a href="{{ asset('storage/'.$identity->indigenous_structure_path) }}" target="_blank" rel="noopener">Lihat dokumen struktur adat</a></div>
                @endif
                @if ($identity->indigenous_regulation_document_path)
                    <div class="col-md-6"><a href="{{ asset('storage/'.$identity->indigenous_regulation_document_path) }}" target="_blank" rel="noopener">Lihat dokumen regulasi adat</a></div>
                @endif
            </div>
        </div>
    </section>
@endsection
