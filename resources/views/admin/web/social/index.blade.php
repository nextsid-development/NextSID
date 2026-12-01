@extends('layouts.admin')

@section('title', 'Media Sosial')
@section('heading', 'Media Sosial')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Tautan media sosial</h2>
            <div class="card-actions"><a class="btn btn-primary" href="{{ $adminPath }}/admin-web/media-sosial/create">Tambah media sosial</a></div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr><th>Ikon</th><th>Nama</th><th>Platform</th><th>Tautan</th><th>Status</th><th>Urutan</th><th><span class="visually-hidden">Aksi</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($links as $link)
                        <tr>
                            <td>
                                @if ($link->image_path)
                                    <img src="{{ asset('storage/'.$link->image_path) }}" alt="" width="40" height="40" class="rounded-circle">
                                @else
                                    <span class="avatar avatar-sm bg-blue-lt">{{ mb_substr($link->name, 0, 1) }}</span>
                                @endif
                            </td>
                            <td>{{ $link->name }}</td>
                            <td>{{ $link->platform }}</td>
                            <td><a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer">{{ $link->url }}</a></td>
                            <td><span class="badge {{ $link->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $link->is_active ? 'Aktif' : 'Tidak aktif' }}</span></td>
                            <td>{{ $link->sort_order }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/admin-web/media-sosial/{{ $link->id }}/edit">Ubah</a>
                                    <form method="POST" action="{{ $adminPath }}/admin-web/media-sosial/{{ $link->id }}" onsubmit="return confirm('Hapus tautan media sosial ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-5">Belum ada media sosial.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($links->hasPages())
            <div class="card-footer">{{ $links->links() }}</div>
        @endif
    </section>
@endsection
