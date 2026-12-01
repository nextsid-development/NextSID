@extends('layouts.admin')

@section('title', 'Wilayah Administratif')
@section('heading', 'Wilayah Administratif')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('region')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar {{ $levelLabel }}</h2>
                @if ($parentContext)
                    <div class="text-secondary">{{ $parentContext }}</div>
                @endif
            </div>
            <div class="card-actions d-flex gap-2">
                @if ($backUrl)
                    <a class="btn btn-outline-secondary" href="{{ $backUrl }}">Kembali</a>
                @endif
                <a class="btn btn-primary" href="{{ $createUrl }}">Tambah {{ $levelLabel }}</a>
            </div>
        </div>
        <div class="card-body border-bottom text-secondary">
            Kelola wilayah bertahap: buka {{ $levelLabels['dusun'] }} untuk mengatur RW, lalu buka RW untuk mengatur RT.
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>{{ $levelLabel }}</th>
                        @if ($childLabel)
                            <th>{{ $childLabel }}</th>
                        @endif
                        <th>Keluarga</th>
                        <th>Penduduk</th>
                        <th class="text-end"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($regions as $region)
                        <tr>
                            <td class="fw-medium">{{ $region->name }}</td>
                            @if ($childLabel)
                                <td>
                                    <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/wilayah?level={{ $childLevel }}&amp;parent={{ $region->id }}">
                                        Kelola {{ $childLabel }} <span class="badge bg-secondary-lt ms-1">{{ $region->children_count }}</span>
                                    </a>
                                </td>
                            @endif
                            <td>{{ $region->families_count }}</td>
                            <td>{{ $region->residents_count }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/wilayah/{{ $region->id }}/edit">Ubah</a>
                                    @if ($region->children_count === 0 && $region->families_count === 0 && $region->residents_count === 0)
                                        <form method="POST" action="{{ $adminPath }}/wilayah/{{ $region->id }}">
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
                            <td colspan="{{ $childLabel ? 5 : 4 }}" class="text-center text-secondary py-5">{{ $emptyMessage }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($regions->hasPages())
            <div class="card-footer">{{ $regions->links() }}</div>
        @endif
    </section>
@endsection
