@extends('layouts.admin')

@section('title', 'Status Desa')
@section('heading', 'Status Desa')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if (session('status_error'))
        <div class="alert alert-danger" role="alert">{{ session('status_error') }}</div>
    @endif

    <ul class="nav nav-tabs mb-3" aria-label="Status pembangunan desa">
        <li class="nav-item">
            <a class="nav-link{{ $tab === 'idm' ? ' active' : '' }}" href="{{ $adminPath }}/status-desa?tab=idm" @if ($tab === 'idm') aria-current="page" @endif>Indeks Desa Membangun (IDM)</a>
        </li>
        <li class="nav-item">
            <a class="nav-link{{ $tab === 'sdgs' ? ' active' : '' }}" href="{{ $adminPath }}/status-desa?tab=sdgs" @if ($tab === 'sdgs') aria-current="page" @endif>SDGs Desa</a>
        </li>
    </ul>

    @if ($data['error'])
        <div class="alert alert-warning" role="status">
            {{ $data['error'] }}
            @if ((! $identity || ($tab === 'idm' ? ! filled($identity->village_code) : ! filled($identity->bps_code))) && auth()->user()->isVillageAdministrator())
                <a class="alert-link" href="{{ $adminPath }}/identitas-desa/edit">Lengkapi identitas desa</a>.
            @endif
        </div>
    @endif

    @if ($tab === 'idm')
        @php
            $idm = $data['data'];
            $summary = $idm['SUMMARIES'] ?? [];
            $villageIdentity = $idm['IDENTITAS'][0] ?? [];
            $rows = $idm['ROW'] ?? [];
            $summaryCards = [
                ['label' => 'Skor IDM saat ini', 'key' => 'SKOR_SAAT_INI', 'style' => 'blue'],
                ['label' => 'Status IDM', 'key' => 'STATUS', 'style' => 'green'],
                ['label' => 'Skor IDM minimal', 'key' => 'SKOR_MINIMAL', 'style' => 'orange'],
                ['label' => 'Target status', 'key' => 'TARGET_STATUS', 'style' => 'azure'],
            ];
        @endphp

        <section class="card">
            <div class="card-header d-flex justify-content-between align-items-center gap-3 flex-wrap">
                <div>
                    <h2 class="card-title">Status IDM Desa</h2>
                    <div class="text-secondary">Indeks Desa Membangun berdasarkan tahun penilaian.</div>
                </div>
                @if (auth()->user()->isVillageAdministrator())
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <form class="d-flex align-items-center gap-2" method="POST" action="{{ $adminPath }}/status-desa/idm/tahun">
                            @csrf
                            @method('PUT')
                            <label class="form-label mb-0" for="idm-year">Tahun IDM</label>
                            <select class="form-select form-select-sm @error('year') is-invalid @enderror" id="idm-year" name="year">
                                @foreach ($years as $year)
                                    <option value="{{ $year }}" @selected($settings->idm_year === $year)>{{ $year }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-outline-primary btn-sm" type="submit">Tampilkan</button>
                        </form>
                        <form method="POST" action="{{ $adminPath }}/status-desa/idm/refresh">
                            @csrf
                            <button class="btn btn-primary btn-sm" type="submit">Perbarui IDM</button>
                        </form>
                    </div>
                @endif
            </div>
            @error('year')
                <div class="card-body pb-0"><div class="text-danger small">{{ $message }}</div></div>
            @enderror
            <div class="card-body">
                @if ($idm)
                    @if ($data['updated_at'])
                        <p class="form-hint mb-3">Data terakhir dimuat {{ \Illuminate\Support\Carbon::parse($data['updated_at'])->format('d M Y H:i') }}.</p>
                    @endif
                    <div class="row row-cards mb-4">
                        @foreach ($summaryCards as $card)
                            @php($value = $summary[$card['key']] ?? null)
                            <div class="col-sm-6 col-xl-3">
                                <article class="card card-sm">
                                    <div class="card-body">
                                        <div class="subheader">{{ $card['label'] }}</div>
                                        <div class="h2 mb-0 text-{{ $card['style'] }}">
                                            {{ is_numeric($value) ? number_format((float) $value, 4, ',', '.') : ($value ?: '—') }}
                                        </div>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>

                    @if ($villageIdentity !== [])
                        <div class="table-responsive mb-4">
                            <table class="table table-sm table-vcenter">
                                <tbody>
                                    <tr><th>Provinsi</th><td>{{ $villageIdentity['nama_provinsi'] ?? '—' }}</td></tr>
                                    <tr><th>Kabupaten / Kota</th><td>{{ $villageIdentity['nama_kab_kota'] ?? '—' }}</td></tr>
                                    <tr><th>Kecamatan</th><td>{{ $villageIdentity['nama_kecamatan'] ?? '—' }}</td></tr>
                                    <tr><th>Desa</th><td>{{ $villageIdentity['nama_desa'] ?? '—' }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <h3 class="h3">Indikator IDM {{ $settings->idm_year }}</h3>
                    <div class="table-responsive">
                        <table class="table table-vcenter table-striped">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Indikator IDM</th>
                                    <th>Skor</th>
                                    <th>Keterangan</th>
                                    <th>Kegiatan yang dapat dilakukan</th>
                                    <th>Nilai</th>
                                    <th>Pusat</th>
                                    <th>Provinsi</th>
                                    <th>Kabupaten</th>
                                    <th>Desa</th>
                                    <th>CSR</th>
                                    <th>Lainnya</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $row)
                                    <tr @if (empty($row['NO'] ?? null)) class="table-active fw-bold" @endif>
                                        <td>{{ $row['NO'] ?? '' }}</td>
                                        <td>{{ $row['INDIKATOR'] ?? '—' }}</td>
                                        <td>{{ $row['SKOR'] ?? '—' }}</td>
                                        <td>{{ $row['KETERANGAN'] ?? '—' }}</td>
                                        <td>{{ $row['KEGIATAN'] ?? '—' }}</td>
                                        <td>{{ $row['NILAI'] ?? '—' }}</td>
                                        <td>{{ $row['PUSAT'] ?? '—' }}</td>
                                        <td>{{ $row['PROV'] ?? '—' }}</td>
                                        <td>{{ $row['KAB'] ?? '—' }}</td>
                                        <td>{{ $row['DESA'] ?? '—' }}</td>
                                        <td>{{ $row['CSR'] ?? '—' }}</td>
                                        <td>{{ $row['LAINNYA'] ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="12" class="text-center text-secondary">Belum ada indikator IDM untuk tahun ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-secondary mb-0">Data IDM akan ditampilkan setelah Kode Desa tersedia dan layanan Kemendesa dapat dihubungi.</p>
                @endif
            </div>
        </section>
    @else
        @php($sdgs = $data['data'])
        <section class="card">
            <div class="card-header d-flex justify-content-between align-items-center gap-3 flex-wrap">
                <div>
                    <h2 class="card-title">Status SDGs Desa</h2>
                    <div class="text-secondary">Capaian tujuan pembangunan berkelanjutan desa.</div>
                </div>
                @if (auth()->user()->isVillageAdministrator())
                    <form method="POST" action="{{ $adminPath }}/status-desa/sdgs/refresh">
                        @csrf
                        <button class="btn btn-primary btn-sm" type="submit">Perbarui SDGs</button>
                    </form>
                @endif
            </div>
            <div class="card-body">
                @if ($sdgs)
                    @if ($data['updated_at'])
                        <p class="form-hint mb-3">Data terakhir dimuat {{ \Illuminate\Support\Carbon::parse($data['updated_at'])->format('d M Y H:i') }}.</p>
                    @endif
                    <div class="card card-sm bg-green-lt mb-4">
                        <div class="card-body text-center">
                            <div class="subheader">Skor SDGs Desa</div>
                            <div class="display-5 fw-bold">{{ number_format($sdgs['average'], 2, ',', '.') }}</div>
                        </div>
                    </div>
                    @if ($sdgs['goals'] !== [])
                        <div class="row row-cards">
                            @foreach ($sdgs['goals'] as $index => $goal)
                                <div class="col-sm-6 col-lg-4">
                                    <article class="card card-sm h-100">
                                        <div class="card-body d-flex align-items-center gap-3">
                                            <span class="avatar bg-green-lt">{{ $index + 1 }}</span>
                                            <div class="min-w-0">
                                                <div class="text-secondary small">Tujuan SDGs {{ $index + 1 }}</div>
                                                <div class="fw-medium text-truncate">{{ $goal['label'] }}</div>
                                            </div>
                                            <span class="badge bg-green-lt ms-auto">{{ number_format($goal['score'], 2, ',', '.') }}</span>
                                        </div>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-secondary mb-0">Belum ada data tujuan SDGs dari layanan Kemendesa.</p>
                    @endif
                @else
                    <p class="text-secondary mb-0">Data SDGs akan ditampilkan setelah Kode BPS tersedia dan layanan Kemendesa dapat dihubungi.</p>
                @endif
            </div>
        </section>
    @endif
@endsection
