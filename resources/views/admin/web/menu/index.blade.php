@extends('layouts.admin')

@section('title', 'Menu')
@section('heading', 'Menu')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('menu')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Navigasi portal publik</h2>
            <div class="card-actions"><a class="btn btn-primary" href="{{ $adminPath }}/admin-web/menu/create">Tambah menu</a></div>
        </div>
        <div class="card-body border-bottom text-secondary">
            Susun menu utama dan submenu. Perubahan aktif langsung tampil pada navigasi portal desa.
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr><th>Nama menu</th><th>Tautan</th><th>Status</th><th>Urutan</th><th>Submenu</th><th><span class="visually-hidden">Aksi</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>{{ $item->tree_label }}</td>
                            <td>
                                @if ($item->link_type === 'none')
                                    <span class="text-secondary">Judul saja</span>
                                @elseif ($item->link_type === 'external')
                                    <span class="badge bg-azure-lt">Eksternal</span> {{ $item->url }}
                                @else
                                    <span class="badge bg-blue-lt">Internal</span> {{ $item->url ?: '/' }}
                                @endif
                            </td>
                            <td><span class="badge {{ $item->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $item->is_active ? 'Aktif' : 'Tidak aktif' }}</span></td>
                            <td>{{ $item->sort_order }}</td>
                            <td>{{ $item->children_count }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/admin-web/menu/{{ $item->id }}/edit">Ubah</a>
                                    @if ($item->children_count === 0)
                                        <form method="POST" action="{{ $adminPath }}/admin-web/menu/{{ $item->id }}" onsubmit="return confirm('Hapus menu ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada menu publik.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="card-footer">{{ $items->links() }}</div>
        @endif
    </section>
@endsection
