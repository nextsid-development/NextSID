@extends('layouts.admin')

@section('title', 'Kategori lembaga')
@section('heading', 'Kategori lembaga')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->has('category'))
        <div class="alert alert-danger" role="alert">{{ $errors->first('category') }}</div>
    @endif

    <section class="card mb-3">
        <div class="card-header"><h2 class="card-title">Tambah kategori</h2></div>
        <form method="POST" action="{{ $adminPath }}/kategori-lembaga">
            @csrf
            <div class="card-body row g-3">
                <div class="col-md-5"><label class="form-label" for="category-name">Nama kategori</label><input class="form-control" id="category-name" name="name" required maxlength="150"></div>
                <div class="col-md-5"><label class="form-label" for="category-description">Deskripsi</label><input class="form-control" id="category-description" name="description" maxlength="500"></div>
                <div class="col-md-1"><label class="form-label" for="category-order">Urutan</label><input class="form-control" id="category-order" name="sort_order" type="number" min="0" value="0" required></div>
                <div class="col-md-1"><label class="form-label" for="category-active">Status</label><select class="form-select" id="category-active" name="is_active"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
            </div>
            <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary" type="submit">Tambah kategori</button></div>
        </form>
    </section>

    <section class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Kategori</th><th>Jumlah lembaga</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td>{{ $category->name }}</td><td>{{ $category->institutions_count }}</td>
                            <td><span class="badge {{ $category->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-end">
                                <form class="d-inline" method="POST" action="{{ $adminPath }}/kategori-lembaga/{{ $category->id }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
