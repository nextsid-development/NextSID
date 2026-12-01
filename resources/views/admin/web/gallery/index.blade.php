@extends('layouts.admin')

@section('title', 'Galeri')
@section('heading', 'Galeri')

@section('content')
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Album foto desa</h2>
            <div class="card-actions">
                <a class="btn btn-primary" href="{{ $adminPath }}/admin-web/galeri/create">Tambah album</a>
            </div>
        </div>
        <div class="card-body">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif
            @if ($albums->isEmpty())
                <p class="text-secondary mb-0">Belum ada album galeri.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter">
                        <thead>
                            <tr>
                                <th>Album</th>
                                <th>Foto</th>
                                <th>Urutan</th>
                                <th>Status</th>
                                <th class="w-1">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($albums as $album)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            @if ($album->coverImage)
                                                <img class="rounded object-fit-cover" src="{{ $album->coverImage->image_path ? asset('storage/'.$album->coverImage->image_path) : $album->coverImage->image_url }}" alt="" width="64" height="48">
                                            @else
                                                <span class="avatar">—</span>
                                            @endif
                                            <div>
                                                <div class="fw-medium">{{ $album->title }}</div>
                                                <div class="text-secondary small">{{ $album->slug }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $album->images_count }}</td>
                                    <td>{{ $album->sort_order }}</td>
                                    <td>
                                        <span class="badge {{ $album->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $album->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        @if ($album->is_featured)
                                            <span class="badge bg-blue-lt">Pilihan</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-list flex-nowrap">
                                            <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/admin-web/galeri/{{ $album->id }}/foto">Foto</a>
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/admin-web/galeri/{{ $album->id }}/edit">Ubah</a>
                                            <form method="POST" action="{{ $adminPath }}/admin-web/galeri/{{ $album->id }}" onsubmit="return confirm('Hapus album ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $albums->links() }}
            @endif
        </div>
    </section>
@endsection
