@extends('layouts.admin')

@section('title', 'Rincian anggota keluarga')
@section('heading', 'Rincian anggota keluarga')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errorMessage)
        <div class="alert alert-danger" role="alert">{{ $errorMessage }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    @php($relationships = ['kepala_keluarga' => 'Kepala keluarga', 'suami' => 'Suami', 'istri' => 'Istri', 'anak' => 'Anak', 'orang_tua' => 'Orang tua', 'lainnya' => 'Lainnya'])

    <section class="card mb-3">
        <div class="card-header">
            <h2 class="card-title">Informasi kartu keluarga</h2>
            <div class="card-actions d-flex gap-2">
                <a class="btn btn-primary" href="{{ $adminPath }}/penduduk/create?family_kk_number={{ $family->kk_number }}&amp;return_to_family={{ $family->id }}">Tambah anggota</a>
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/keluarga/{{ $family->id }}/edit">Ubah data KK</a>
            </div>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Nomor KK</dt>
                <dd class="col-sm-9">{{ $family->kk_number }}</dd>
                <dt class="col-sm-3">Kepala keluarga</dt>
                <dd class="col-sm-9">{{ $family->head?->name ?? 'Belum ditentukan' }}</dd>
                <dt class="col-sm-3">Alamat</dt>
                <dd class="col-sm-9">{{ $family->address ?: '—' }}</dd>
                <dt class="col-sm-3">Wilayah</dt>
                <dd class="col-sm-9">{{ collect([$family->region?->parent?->parent?->name, $family->region?->parent?->name ? 'RW '.$family->region->parent->name : null, $family->region?->name ? 'RT '.$family->region->name : null])->filter()->join(' / ') ?: '—' }}</dd>
            </dl>
        </div>
    </section>

    <section class="card mb-3">
        <div class="card-header">
            <h2 class="card-title">Tambahkan penduduk yang sudah ada</h2>
        </div>
        <div class="card-body">
            <p class="text-secondary">Cari penduduk lepas berdasarkan nama atau NIK. Hanya penduduk yang belum terhubung ke keluarga dan belum memiliki nomor KK yang dapat ditambahkan.</p>
            <form method="GET" action="{{ $adminPath }}/keluarga/{{ $family->id }}" class="mb-3">
                <div class="row g-2">
                    <div class="col">
                        <input class="form-control" type="search" name="resident_search" value="{{ $residentSearch }}" placeholder="Masukkan minimal 2 karakter nama atau NIK" aria-label="Cari penduduk lepas">
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari penduduk</button></div>
                    @if ($residentSearch !== '')
                        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ $adminPath }}/keluarga/{{ $family->id }}">Hapus pencarian</a></div>
                    @endif
                </div>
            </form>

            @if (! $canSearchResidents)
                <p class="mb-0 text-secondary">Masukkan minimal 2 karakter untuk mencari penduduk yang dapat ditambahkan.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter">
                        <thead>
                            <tr>
                                <th>NIK</th>
                                <th>Nama</th>
                                <th>Jenis kelamin</th>
                                <th>Hubungan</th>
                                <th><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($availableResidents as $resident)
                                <tr>
                                    <td>{{ $resident->nik }}</td>
                                    <td>{{ $resident->name }}</td>
                                    <td>{{ $resident->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                                    <td colspan="2">
                                        <form method="POST" action="{{ $adminPath }}/keluarga/{{ $family->id }}/anggota" class="d-flex flex-wrap gap-2">
                                            @csrf
                                            <input type="hidden" name="resident_id" value="{{ $resident->id }}">
                                            <input type="hidden" name="resident_search" value="{{ $residentSearch }}">
                                            <select class="form-select form-select-sm w-auto" name="family_relationship" aria-label="Hubungan {{ $resident->name }}" required>
                                                <option value="">Pilih hubungan</option>
                                                @foreach ($relationships as $value => $label)
                                                    @if (! $hasHead || $value !== 'kepala_keluarga')
                                                        <option value="{{ $value }}">{{ $label }}</option>
                                                    @endif
                                                @endforeach
                                            </select>
                                            <button class="btn btn-sm btn-primary" type="submit">Tambahkan ke KK</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-4">Tidak ada penduduk lepas yang cocok dengan pencarian.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($availableResidents->hasPages())
                    <div class="mt-3">{{ $availableResidents->links() }}</div>
                @endif
            @endif
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar anggota keluarga</h2>
            <div class="card-actions">
                <span class="text-secondary">{{ $members->count() }} anggota</span>
            </div>
        </div>
        <div class="card-body py-2">
            <p class="mb-0 text-secondary">Keluarkan dari KK hanya untuk mengoreksi penautan. Biodata penduduk tetap ada; tindakan ini tidak membuat KK baru.</p>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>NIK</th>
                        <th>Nama</th>
                        <th>Tanggal lahir</th>
                        <th>Jenis kelamin</th>
                        <th>Hubungan</th>
                        <th>Status</th>
                        <th><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td>{{ $member->nik }}</td>
                            <td>{{ $member->name }}</td>
                            <td>{{ $member->birth_date?->format('d-m-Y') ?? '—' }}</td>
                            <td>{{ $member->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                            <td>{{ $relationships[$member->family_relationship] ?? 'Lainnya' }}</td>
                            <td><span class="badge {{ $member->status === 'active' ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $member->status === 'active' ? 'Aktif' : 'Tidak aktif' }}</span></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/penduduk/{{ $member->id }}/edit">Ubah data</a>
                                    @if ($member->family_relationship !== 'kepala_keluarga')
                                        <form method="POST" action="{{ $adminPath }}/keluarga/{{ $family->id }}/anggota/{{ $member->id }}" onsubmit="return confirm('Keluarkan anggota ini dari KK? Biodata penduduk tidak akan dihapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Keluarkan dari KK</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-5">Belum ada penduduk yang tercatat sebagai anggota keluarga ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            <a class="btn btn-outline-secondary" href="{{ $adminPath }}/keluarga">Kembali ke daftar keluarga</a>
        </div>
    </section>
@endsection
