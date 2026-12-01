@extends('layouts.admin')

@section('title', 'Data penduduk')
@section('heading', 'Data penduduk')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <div class="alert alert-info" role="note">
        Impor dan ekspor memakai 44 kolom OpenSID Umum 2607.0.1. Kolom OpenSID yang belum dikelola NextSID tetap tersedia setelah impor; untuk data yang dibuat langsung di NextSID, nilai kolom tersebut belum terisi.
    </div>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar penduduk</h2>
            <div class="card-actions">
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-secondary" href="{{ $adminPath }}/penduduk/impor">Impor Excel</a>
                    <a class="btn btn-outline-secondary" href="{{ $adminPath }}/penduduk/ekspor">Ekspor Excel</a>
                    <a class="btn btn-primary" href="{{ $adminPath }}/penduduk/create">Tambah penduduk</a>
                </div>
            </div>
        </div>
        <div class="card-body border-bottom py-3">
            <form method="GET" action="{{ $adminPath }}/penduduk">
                <div class="row g-2">
                    <div class="col">
                        <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Cari nama, NIK, atau nomor KK" aria-label="Cari data penduduk">
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-outline-primary" type="submit">Cari</button>
                    </div>
                    @if ($search !== '')
                        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ $adminPath }}/penduduk">Hapus pencarian</a></div>
                    @endif
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter text-nowrap">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>NIK</th>
                        <th>Nomor KK</th>
                        <th>Jenis kelamin</th>
                        <th>Dusun / RT / RW</th>
                        <th>Status</th>
                        <th><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($residents as $resident)
                        <tr>
                            <td>{{ $resident->name }}</td>
                            <td>{{ $resident->nik }}</td>
                            <td>
                                @if ($resident->family)
                                    <a href="{{ $adminPath }}/keluarga?search={{ urlencode($resident->family->kk_number) }}">{{ $resident->family->kk_number }}</a>
                                @else
                                    {{ $resident->kk_number ?: '—' }}
                                @endif
                            </td>
                            <td>{{ $resident->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                            <td>{{ collect([$resident->dusun, $resident->rt ? 'RT '.$resident->rt : null, $resident->rw ? 'RW '.$resident->rw : null])->filter()->join(' / ') ?: '—' }}</td>
                            <td>
                                <span class="badge {{ $resident->status === 'active' ? 'bg-green-lt' : 'bg-secondary-lt' }}">
                                    {{ $resident->status === 'active' ? 'Aktif' : 'Tidak aktif' }}
                                </span>
                            </td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/penduduk/{{ $resident->id }}/edit">Ubah</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-5">
                                {{ $search !== '' ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data penduduk.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($residents->hasPages())
            <div class="card-footer d-flex align-items-center">
                <p class="m-0 text-secondary">Menampilkan {{ $residents->firstItem() }}–{{ $residents->lastItem() }} dari {{ $residents->total() }} data</p>
                <div class="ms-auto">{{ $residents->links() }}</div>
            </div>
        @endif
    </section>
@endsection
