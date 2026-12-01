@extends('layouts.admin')

@section('title', 'Data keluarga')
@section('heading', 'Data keluarga')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('family')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Kartu keluarga</h2>
            <div class="card-actions">
                <a class="btn btn-primary" href="{{ $adminPath }}/keluarga/create">Tambah keluarga</a>
            </div>
        </div>
        <div class="card-body border-bottom py-3">
            <form method="GET" action="{{ $adminPath }}/keluarga">
                <div class="row g-2">
                    <div class="col">
                        <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Cari nomor KK, nama, NIK, atau alamat" aria-label="Cari data keluarga">
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button></div>
                    @if ($search !== '')
                        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ $adminPath }}/keluarga">Hapus pencarian</a></div>
                    @endif
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Nomor KK</th>
                        <th>Kepala keluarga</th>
                        <th>Dusun / RW / RT</th>
                        <th>Anggota</th>
                        <th><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($families as $family)
                        <tr>
                            <td>{{ $family->kk_number }}</td>
                            <td>{{ $family->head?->name ?? 'Belum ditentukan' }}</td>
                            <td>{{ collect([$family->region?->parent?->parent?->name, $family->region?->parent?->name ? 'RW '.$family->region->parent->name : null, $family->region?->name ? 'RT '.$family->region->name : null])->filter()->join(' / ') ?: '—' }}</td>
                            <td>{{ $family->residents_count }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/keluarga/{{ $family->id }}">Rincian anggota</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/keluarga/{{ $family->id }}/edit">Ubah</a>
                                    @if ($family->residents_count === 0)
                                        <form method="POST" action="{{ $adminPath }}/keluarga/{{ $family->id }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-5">{{ $search !== '' ? 'Tidak ada keluarga yang cocok dengan pencarian.' : 'Belum ada data keluarga.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($families->hasPages())
            <div class="card-footer d-flex align-items-center">
                <p class="m-0 text-secondary">Menampilkan {{ $families->firstItem() }}–{{ $families->lastItem() }} dari {{ $families->total() }} keluarga</p>
                <div class="ms-auto">{{ $families->links() }}</div>
            </div>
        @endif
    </section>
@endsection
