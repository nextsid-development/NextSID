@extends('layouts.admin')

@section('title', 'Foto · '.$album->title)
@section('heading', 'Foto album: '.$album->title)

@section('content')
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar foto</h2>
            <div class="card-actions btn-list">
                <a class="btn btn-primary" href="{{ $adminPath }}/admin-web/galeri/{{ $album->id }}/foto/create">Tambah foto</a>
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/galeri">Kembali ke album</a>
            </div>
        </div>
        <div class="card-body">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($images->isEmpty())
                <p class="text-secondary mb-0">Album ini belum memiliki foto.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter">
                        <thead><tr><th>Foto</th><th>Sumber</th><th>Urutan</th><th>Status</th><th class="w-1">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($images as $image)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img class="rounded object-fit-cover" src="{{ $image->image_path ? asset('storage/'.$image->image_path) : $image->image_url }}" alt="" width="72" height="54">
                                            <div><div class="fw-medium">{{ $image->title }}</div><div class="text-secondary small">{{ $image->caption }}</div></div>
                                        </div>
                                    </td>
                                    <td>{{ $image->source_type === 'upload' ? 'Unggahan' : 'URL' }}</td>
                                    <td>{{ $image->sort_order }}</td>
                                    <td><span class="badge {{ $image->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $image->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td>
                                        <div class="btn-list flex-nowrap">
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/admin-web/galeri/{{ $album->id }}/foto/{{ $image->id }}/edit">Ubah</a>
                                            <form method="POST" action="{{ $adminPath }}/admin-web/galeri/{{ $album->id }}/foto/{{ $image->id }}" onsubmit="return confirm('Hapus foto ini?')">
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
                {{ $images->links() }}
            @endif
        </div>
    </section>
@endsection
