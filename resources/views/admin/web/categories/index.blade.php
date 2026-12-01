@extends('layouts.admin')

@section('title', 'Kategori')
@section('heading', 'Kategori')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('category')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Kategori artikel</h2>
            <div class="card-actions">
                <a class="btn btn-primary" href="{{ $adminPath }}/admin-web/kategori/create">Tambah kategori</a>
            </div>
        </div>
        <div class="card-body border-bottom">
            <form method="GET" action="{{ $adminPath }}/admin-web/kategori" class="row g-2">
                <div class="col">
                    <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Cari nama kategori" aria-label="Cari kategori">
                </div>
                <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button></div>
                @if ($search !== '')
                    <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/kategori">Hapus pencarian</a></div>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr><th>Nama kategori</th><th>Slug</th><th>Status</th><th>Subkategori</th><th>Artikel</th><th><span class="visually-hidden">Aksi</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>{{ $category->tree_label }}</td>
                            <td><code>{{ $category->slug }}</code></td>
                            <td><span class="badge {{ $category->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td>{{ $category->children_count }}</td>
                            <td>{{ $category->articles_count }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/admin-web/kategori/{{ $category->id }}/edit">Ubah</a>
                                    @if ($category->children_count === 0 && $category->articles_count === 0)
                                        <form method="POST" action="{{ $adminPath }}/admin-web/kategori/{{ $category->id }}" onsubmit="return confirm('Hapus kategori ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada kategori artikel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($categories->hasPages())
            <div class="card-footer">{{ $categories->links() }}</div>
        @endif
    </section>
@endsection
