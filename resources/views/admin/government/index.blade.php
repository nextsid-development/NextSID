@extends('layouts.admin')

@section('title', 'Pemerintah Desa')
@section('heading', 'Pemerintah Desa')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Susunan pemerintahan</h2>
                <div class="text-secondary">Atur jabatan dan perangkat yang ditampilkan pada portal desa.</div>
            </div>
            <div class="card-actions">
                <a class="btn btn-primary" href="{{ $adminPath }}/pemerintahan-desa/create">Tambah perangkat</a>
            </div>
        </div>
        <div class="card-body border-bottom pb-0">
            <h3 class="card-title">Pengaturan slider aparatur</h3>
        </div>
        <form class="card-body border-bottom" method="POST" action="{{ $adminPath }}/pemerintahan-desa/pengaturan-slider">
            @csrf
            @method('PUT')
            <div class="row align-items-end g-3">
                <div class="col-md-6">
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="autoplay" value="1" @checked(old('autoplay', $sliderSettings['autoplay'] ?? true))>
                        <span class="form-check-label">Putar slider aparatur secara otomatis</span>
                    </label>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="interval_seconds">Jeda putar (detik)</label>
                    <input class="form-control @error('interval_seconds') is-invalid @enderror" id="interval_seconds" name="interval_seconds" type="number" min="3" max="30" value="{{ old('interval_seconds', $sliderSettings['interval_seconds'] ?? 5) }}" required>
                    @error('interval_seconds') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3"><button class="btn btn-outline-primary" type="submit">Simpan pengaturan slider</button></div>
            </div>
        </form>
        <div class="card-body border-bottom py-3">
            <form method="GET" action="{{ $adminPath }}/pemerintahan-desa">
                <div class="row g-2">
                    <div class="col">
                        <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Cari NIK, nama, jabatan, NIP, atau kontak" aria-label="Cari perangkat desa">
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button></div>
                    @if ($search !== '')
                        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ $adminPath }}/pemerintahan-desa">Hapus pencarian</a></div>
                    @endif
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Jabatan</th>
                        <th>Nama</th>
                        <th>NIK</th>
                        <th>NIP</th>
                        <th>Kontak</th>
                        <th>Urutan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($officials as $official)
                        <tr>
                            <td>
                                @if ($official->photo_path)
                                    <img src="{{ asset('storage/'.$official->photo_path) }}" alt="Foto {{ $official->display_name }}" width="44" height="44" class="rounded object-fit-cover">
                                @else
                                    <span class="avatar avatar-sm bg-blue-lt">{{ mb_substr($official->display_name, 0, 1) }}</span>
                                @endif
                            </td>
                            <td class="fw-medium">{{ $official->position }}</td>
                            <td>{{ $official->display_name }}</td>
                            <td>{{ $official->display_nik ?: '—' }}</td>
                            <td>{{ $official->nip ?: '—' }}</td>
                            <td>{{ $official->phone ?: ($official->email ?: '—') }}</td>
                            <td>{{ $official->sort_order }}</td>
                            <td>
                                @if ($official->is_active)
                                    <span class="badge bg-green-lt">Ditampilkan</span>
                                @else
                                    <span class="badge bg-secondary-lt">Disembunyikan</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/pemerintahan-desa/{{ $official->id }}/edit">Ubah</a>
                                    <form method="POST" action="{{ $adminPath }}/pemerintahan-desa/{{ $official->id }}" onsubmit="return confirm('Hapus data perangkat ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-secondary py-5">{{ $search !== '' ? 'Tidak ada perangkat yang cocok dengan pencarian.' : 'Belum ada susunan pemerintahan desa.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($officials->hasPages())
            <div class="card-footer d-flex align-items-center">
                <p class="m-0 text-secondary">Menampilkan {{ $officials->firstItem() }}–{{ $officials->lastItem() }} dari {{ $officials->total() }} perangkat</p>
                <div class="ms-auto">{{ $officials->links() }}</div>
            </div>
        @endif
    </section>
@endsection
