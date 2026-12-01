@extends('layouts.admin')

@section('title', 'Lembaga desa')
@section('heading', 'Lembaga desa')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="card mb-3">
        <div class="card-header"><h2 class="card-title">Tambah lembaga desa</h2></div>
        <form method="POST" action="{{ $adminPath }}/lembaga-desa">
            @csrf
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="institution-category">Kategori</label>
                    <select class="form-select" id="institution-category" name="category_id" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label" for="institution-name">Nama lembaga</label><input class="form-control" id="institution-name" name="name" required maxlength="150"></div>
                <div class="col-md-4"><label class="form-label" for="institution-leader">Ketua</label><input class="form-control" id="institution-leader" name="leader_name" maxlength="150"></div>
                <div class="col-md-4"><label class="form-label" for="institution-phone">Telepon</label><input class="form-control" id="institution-phone" name="phone" maxlength="30"></div>
                <div class="col-md-6"><label class="form-label" for="institution-address">Alamat</label><input class="form-control" id="institution-address" name="address" maxlength="500"></div>
                <div class="col-md-2"><label class="form-label" for="institution-active">Status</label><select class="form-select" id="institution-active" name="is_active"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
            </div>
            <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary" type="submit">Tambah lembaga</button></div>
        </form>
    </section>

    <section class="card">
        <div class="card-header"><h2 class="card-title">Daftar lembaga</h2></div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Nama</th><th>Kategori</th><th>Ketua</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($institutions as $institution)
                        <tr>
                            <td>{{ $institution->name }}</td><td>{{ $institution->category?->name }}</td><td>{{ $institution->leader_name ?: '—' }}</td>
                            <td><span class="badge {{ $institution->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $institution->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-end">
                                <form class="d-inline" method="POST" action="{{ $adminPath }}/lembaga-desa/{{ $institution->id }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada lembaga desa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
