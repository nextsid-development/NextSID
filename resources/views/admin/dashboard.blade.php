@extends('layouts.admin')

@section('title', 'Beranda')
@section('heading', 'Beranda desa')

@section('content')
    <div class="admin-dashboard">
    @php
        $populationTotal = $men + $women;
        $menShare = $populationTotal > 0 ? round($men / $populationTotal * 100) : 0;
        $womenShare = $populationTotal > 0 ? 100 - $menShare : 0;
    @endphp
    @php
        $populationModule = \Illuminate\Support\Facades\Schema::hasTable('village_modules')
            ? \App\Models\VillageModule::query()->find('kependudukan')
            : null;
        $populationModuleEnabled = $canViewPopulation && ($populationModule === null
            || ($populationModule->is_available && $populationModule->is_enabled));
    @endphp

    <section class="dashboard-welcome card card-sm mb-3" aria-labelledby="admin-welcome-title">
        <div class="card-body">
            <div class="row align-items-center g-3">
                <div class="col-lg">
                    <div class="d-flex align-items-center gap-2 mb-1 text-white-50 small">
                        @include('partials.admin-icon', ['name' => 'home'])
                        <span>Pusat administrasi {{ strtolower($village['administrative_term'] ?? 'desa') }}</span>
                        <span class="ms-2">{{ now()->format('d/m/Y') }}</span>
                    </div>
                    <h2 class="welcome-title mb-1" id="admin-welcome-title">Selamat datang, {{ auth()->user()->name }}</h2>
                    <p class="welcome-copy mb-0 small">Pantau data dan layanan {{ $village['display_name'] ?? $village['name'] }} dari satu tempat.</p>
                </div>
                <div class="col-lg-auto d-flex flex-wrap gap-2">
                    @if ($canCreateResidents && $populationModuleEnabled)
                        <a class="btn btn-sm btn-light" href="{{ $adminPath }}/penduduk/create">
                            @include('partials.admin-icon', ['name' => 'user-plus'])
                            Tambah penduduk
                        </a>
                    @endif
                    @if (auth()->user()->hasGroupPermission('layanan-surat', 2))
                    <a class="btn btn-sm btn-outline-light" href="{{ $adminPath }}/surat/create">
                        @include('partials.admin-icon', ['name' => 'mail'])
                        Buat surat
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="row row-cards g-2 mb-3">
        @if ($populationModuleEnabled)
            <div class="col-6 col-md-4 col-xxl-2">
                <a class="card dashboard-stat dashboard-link" href="{{ $adminPath }}/penduduk">
                    <div class="card-body"><div class="d-flex align-items-center">
                        <span class="dashboard-stat-icon bg-blue-lt text-blue me-2">@include('partials.admin-icon', ['name' => 'users'])</span>
                        <div class="min-w-0"><div class="dashboard-stat-label">Penduduk</div><div class="dashboard-stat-value">{{ number_format($totalResidents, 0, ',', '.') }}</div></div>
                    </div></div>
                </a>
            </div>
            <div class="col-6 col-md-4 col-xxl-2">
                <a class="card dashboard-stat dashboard-link" href="{{ $adminPath }}/penduduk">
                    <div class="card-body"><div class="d-flex align-items-center">
                        <span class="dashboard-stat-icon bg-green-lt text-green me-2">@include('partials.admin-icon', ['name' => 'user-plus'])</span>
                        <div class="min-w-0"><div class="dashboard-stat-label">Penduduk aktif</div><div class="dashboard-stat-value">{{ number_format($activeResidents, 0, ',', '.') }}</div><div class="text-secondary small mt-1">Nonaktif {{ number_format($inactiveResidents, 0, ',', '.') }}</div></div>
                    </div></div>
                </a>
            </div>
            <div class="col-6 col-md-4 col-xxl-2">
                <a class="card dashboard-stat dashboard-link" href="{{ $adminPath }}/keluarga">
                    <div class="card-body"><div class="d-flex align-items-center">
                        <span class="dashboard-stat-icon bg-purple-lt text-purple me-2">@include('partials.admin-icon', ['name' => 'home'])</span>
                        <div class="min-w-0"><div class="dashboard-stat-label">Kartu keluarga</div><div class="dashboard-stat-value">{{ number_format($totalFamilies, 0, ',', '.') }}</div></div>
                    </div></div>
                </a>
            </div>
        @endif
        @if ($canViewOfficials)
            <div class="col-6 col-md-4 col-xxl-2">
                <a class="card dashboard-stat dashboard-link" href="{{ $adminPath }}/pemerintahan-desa">
                    <div class="card-body"><div class="d-flex align-items-center">
                        <span class="dashboard-stat-icon bg-cyan-lt text-cyan me-2">@include('partials.admin-icon', ['name' => 'building'])</span>
                        <div class="min-w-0"><div class="dashboard-stat-label">Perangkat aktif</div><div class="dashboard-stat-value">{{ number_format($activeOfficials, 0, ',', '.') }}</div></div>
                    </div></div>
                </a>
            </div>
        @endif
        @if ($canViewLetters)
            <div class="col-6 col-md-4 col-xxl-2">
                <a class="card dashboard-stat dashboard-link" href="{{ $adminPath }}/surat?status=draft">
                    <div class="card-body"><div class="d-flex align-items-center">
                        <span class="dashboard-stat-icon bg-yellow-lt text-yellow me-2">@include('partials.admin-icon', ['name' => 'mail'])</span>
                        <div class="min-w-0"><div class="dashboard-stat-label">Surat draf</div><div class="dashboard-stat-value">{{ number_format($draftLetters, 0, ',', '.') }}</div></div>
                    </div></div>
                </a>
            </div>
            <div class="col-6 col-md-4 col-xxl-2">
                <a class="card dashboard-stat dashboard-link" href="{{ $adminPath }}/surat">
                    <div class="card-body"><div class="d-flex align-items-center">
                        <span class="dashboard-stat-icon bg-azure-lt text-azure me-2">@include('partials.admin-icon', ['name' => 'archive'])</span>
                        <div class="min-w-0"><div class="dashboard-stat-label">Surat terbit bulan ini</div><div class="dashboard-stat-value">{{ number_format($monthlyIssuedLetters, 0, ',', '.') }}</div></div>
                    </div></div>
                </a>
            </div>
        @endif
    </div>

    @if ($canViewLetters || count($adminNotifications ?? []) > 0)
    <section class="card mb-3" aria-labelledby="admin-follow-up-title">
        <div class="card-header">
            <div>
                <h2 class="card-title" id="admin-follow-up-title">Perlu ditindaklanjuti</h2>
                <div class="text-secondary">Pekerjaan yang masih menunggu proses.</div>
            </div>
        </div>
        <div class="list-group list-group-flush">
            <a class="list-group-item list-group-item-action d-flex align-items-center gap-3" href="{{ $adminPath }}/surat?status=draft">
                <span class="dashboard-stat-icon bg-yellow-lt text-yellow">@include('partials.admin-icon', ['name' => 'mail'])</span>
                <span class="flex-fill">
                    <span class="d-block fw-medium">Surat draf</span>
                    <span class="d-block text-secondary small">Periksa dan terbitkan surat yang masih draf.</span>
                </span>
                <span class="badge bg-yellow-lt">{{ number_format($draftLetters, 0, ',', '.') }}</span>
            </a>
            @foreach ($adminNotifications ?? [] as $notification)
                <a class="list-group-item list-group-item-action d-flex align-items-center gap-3" href="{{ $notification['url'] }}">
                    <span class="dashboard-stat-icon bg-azure-lt text-azure">@include('partials.admin-icon', ['name' => $notification['icon']])</span>
                    <span class="flex-fill">
                        <span class="d-block fw-medium">{{ $notification['label'] }}</span>
                        <span class="d-block text-secondary small">{{ $notification['description'] }}</span>
                    </span>
                    <span class="badge bg-yellow-lt">{{ number_format($notification['count'], 0, ',', '.') }}</span>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    <div class="row row-cards g-2 mb-3">
        @if ($populationModuleEnabled)
        <div class="col-xl-4">
            <section class="card h-100">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Jenis kelamin</h2>
                        <div class="text-secondary small">Komposisi data penduduk terdaftar.</div>
                    </div>
                    <a class="btn btn-sm btn-ghost-secondary ms-auto" href="{{ $adminPath }}/statistik-kependudukan" aria-label="Buka statistik kependudukan">
                        @include('partials.admin-icon', ['name' => 'chart'])
                    </a>
                </div>
                <div class="card-body">
                    @if ($populationTotal > 0)
                        <div class="d-flex justify-content-between mb-2">
                            <span>Laki-laki <strong>{{ number_format($men, 0, ',', '.') }}</strong></span>
                            <span class="text-secondary">{{ $menShare }}%</span>
                        </div>
                        <div class="progress progress-sm mb-4" role="progressbar" aria-label="Persentase penduduk laki-laki" aria-valuenow="{{ $menShare }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar bg-blue" style="width: {{ $menShare }}%"></div>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Perempuan <strong>{{ number_format($women, 0, ',', '.') }}</strong></span>
                            <span class="text-secondary">{{ $womenShare }}%</span>
                        </div>
                        <div class="progress progress-sm" role="progressbar" aria-label="Persentase penduduk perempuan" aria-valuenow="{{ $womenShare }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar bg-pink" style="width: {{ $womenShare }}%"></div>
                        </div>
                    @else
                        <div class="empty">
                            <p class="empty-title">Belum ada data penduduk</p>
                            <p class="empty-subtitle text-secondary">Tambahkan atau impor data untuk melihat ringkasan kependudukan.</p>
                            <div class="empty-action">
                                <a class="btn btn-primary" href="{{ $adminPath }}/penduduk/create">Tambah penduduk</a>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        </div>
        <div class="col-xl-4">
            <section class="card h-100">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Kelompok umur</h2>
                        <div class="text-secondary small">Berdasarkan tanggal lahir yang tercatat.</div>
                    </div>
                    <a class="btn btn-sm btn-ghost-secondary ms-auto" href="{{ $adminPath }}/statistik-kependudukan" aria-label="Buka statistik kependudukan">
                        @include('partials.admin-icon', ['name' => 'chart'])
                    </a>
                </div>
                <div class="card-body">
                    @php
                        $agePopulationTotal = $residentAgeGroups['children'] + $residentAgeGroups['productive'] + $residentAgeGroups['elderly'];
                        $childShare = $agePopulationTotal > 0 ? round($residentAgeGroups['children'] / $agePopulationTotal * 100) : 0;
                        $productiveShare = $agePopulationTotal > 0 ? round($residentAgeGroups['productive'] / $agePopulationTotal * 100) : 0;
                        $elderlyShare = $agePopulationTotal > 0 ? round($residentAgeGroups['elderly'] / $agePopulationTotal * 100) : 0;
                    @endphp
                    @foreach ([
                        ['label' => 'Anak (0–17)', 'key' => 'children', 'share' => $childShare, 'color' => 'bg-cyan'],
                        ['label' => 'Produktif (18–59)', 'key' => 'productive', 'share' => $productiveShare, 'color' => 'bg-blue'],
                        ['label' => 'Lansia (60+)', 'key' => 'elderly', 'share' => $elderlyShare, 'color' => 'bg-purple'],
                    ] as $ageGroup)
                        <div class="d-flex justify-content-between mb-1 small">
                            <span>{{ $ageGroup['label'] }}</span>
                            <span class="text-secondary">{{ number_format($residentAgeGroups[$ageGroup['key']], 0, ',', '.') }}</span>
                        </div>
                        <div class="progress progress-sm mb-3" role="progressbar" aria-label="{{ $ageGroup['label'] }}" aria-valuenow="{{ $ageGroup['share'] }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar {{ $ageGroup['color'] }}" style="width: {{ $ageGroup['share'] }}%"></div>
                        </div>
                    @endforeach
                    <div class="d-flex justify-content-between border-top pt-2 small text-secondary">
                        <span>Tanggal lahir belum diisi</span>
                        <strong>{{ number_format($residentAgeGroups['unknown'], 0, ',', '.') }}</strong>
                    </div>
                </div>
            </section>
        </div>
        @endif
        @if ($canViewRegion || $canViewPopulation || $canViewLetters || auth()->user()->isVillageAdministrator())
        <div class="col-xl-4">
            <section class="card h-100">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Akses cepat</h2>
                        <div class="text-secondary small">Menu yang sering digunakan.</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                    @if (auth()->user()->isVillageAdministrator())
                        <div class="col-6"><a class="dashboard-quick-link" href="{{ $adminPath }}/identitas-desa">@include('partials.admin-icon', ['name' => 'building'])<span>Identitas Desa</span></a></div>
                    @endif
                    @if ($canViewRegion)
                    <div class="col-6"><a class="dashboard-quick-link" href="{{ $adminPath }}/wilayah">@include('partials.admin-icon', ['name' => 'map'])<span>Wilayah</span></a></div>
                    <div class="col-6"><a class="dashboard-quick-link" href="{{ $adminPath }}/pemerintahan-desa">@include('partials.admin-icon', ['name' => 'users'])<span>Pemerintahan</span></a></div>
                    @endif
                    @if ($canCreateResidents && $populationModuleEnabled)
                        <div class="col-6"><a class="dashboard-quick-link" href="{{ $adminPath }}/penduduk/impor">@include('partials.admin-icon', ['name' => 'database'])<span>Impor penduduk</span></a></div>
                    @endif
                    @if ($populationModuleEnabled)
                        <div class="col-6"><a class="dashboard-quick-link" href="{{ $adminPath }}/keluarga">@include('partials.admin-icon', ['name' => 'home'])<span>Kartu keluarga</span></a></div>
                        <div class="col-6"><a class="dashboard-quick-link" href="{{ $adminPath }}/log-penduduk">@include('partials.admin-icon', ['name' => 'clock'])<span>Log penduduk</span></a></div>
                    @endif
                    @if (auth()->user()->isVillageAdministrator())
                        <div class="col-6"><a class="dashboard-quick-link" href="{{ $adminPath }}/pengguna">@include('partials.admin-icon', ['name' => 'settings'])<span>Pengguna</span></a></div>
                    @endif
                    </div>
                    @if ($canViewRegion)
                    <div class="row g-2 mt-2 border-top pt-3 text-center">
                        <div class="col-4">
                            <div class="text-secondary small">{{ $village['subdivision_term'] ?? 'Dusun' }}</div>
                            <div class="fw-semibold">{{ number_format($regionCounts['dusun'] ?? 0, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-secondary small">RW</div>
                            <div class="fw-semibold">{{ number_format($regionCounts['rw'] ?? 0, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-secondary small">RT</div>
                            <div class="fw-semibold">{{ number_format($regionCounts['rt'] ?? 0, 0, ',', '.') }}</div>
                        </div>
                    </div>
                    @endif
                </div>
            </section>
        </div>
        @endif
    </div>

    <div class="row row-cards g-2">
        @if ($populationModuleEnabled)
        <div class="col-xl-5">
            <section class="card h-100">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Aktivitas penduduk</h2>
                        <div class="text-secondary small">Perubahan data terbaru.</div>
                    </div>
                    <a class="btn btn-sm btn-ghost-secondary ms-auto" href="{{ $adminPath }}/log-penduduk">Semua</a>
                </div>
                <div class="card-body py-2">
                    @forelse ($recentPopulationLogs as $log)
                        <div class="dashboard-activity-item">
                            <span class="dashboard-stat-icon {{ $log->action === 'create' ? 'bg-green-lt text-green' : 'bg-azure-lt text-azure' }}">
                                @include('partials.admin-icon', ['name' => $log->action === 'create' ? 'user-plus' : 'users'])
                            </span>
                            <div class="min-w-0 flex-fill">
                                <div class="fw-medium">{{ $log->resident?->name ?? 'Penduduk tidak tersedia' }}</div>
                                <div class="text-secondary">{{ $log->description }}</div>
                            </div>
                            <time class="text-secondary text-nowrap">{{ $log->created_at->format('d/m H:i') }}</time>
                        </div>
                    @empty
                        <div class="empty py-3">
                            <p class="empty-title">Belum ada aktivitas kependudukan</p>
                            <p class="empty-subtitle text-secondary">Perubahan data penduduk akan tampil di sini.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
        @endif
        @if ($canViewLetters)
        <div class="col-xl-7">
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Surat terbaru</h2>
                        <div class="text-secondary">Aktivitas arsip surat desa.</div>
                    </div>
                    <a class="btn btn-sm btn-outline-secondary ms-auto" href="{{ $adminPath }}/surat">Semua surat</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr>
                                <th>Nomor</th>
                                <th>Jenis surat</th>
                                <th>Pemohon</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentLetters as $letter)
                                <tr>
                                    <td><a href="{{ $adminPath }}/surat/{{ $letter->id }}">{{ $letter->letter_number }}</a></td>
                                    <td>{{ $letter->letter_type }}</td>
                                    <td>{{ $letter->resident?->name ?? 'Penduduk tidak tersedia' }}</td>
                                    <td>{{ $letter->letter_date->format('d/m/Y') }}</td>
                                    <td>
                                        @if ($letter->status === \App\Models\IssuedLetter::STATUS_ISSUED)
                                            <span class="badge bg-green-lt">Terbit</span>
                                        @elseif ($letter->status === \App\Models\IssuedLetter::STATUS_CANCELLED)
                                            <span class="badge bg-red-lt">Dibatalkan</span>
                                        @else
                                            <span class="badge bg-yellow-lt">Draf</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada surat yang tercatat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        @endif
    </div>
    </div>
@endsection
