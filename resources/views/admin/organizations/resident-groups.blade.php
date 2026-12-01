@extends('layouts.admin')

@section('title', 'Kelompok penduduk')
@section('heading', 'Kelompok penduduk')

@section('content')
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <section class="card mb-3">
        <div class="card-header"><h2 class="card-title">Tambah kelompok</h2></div>
        <form method="POST" action="{{ $adminPath }}/kelompok">
            @csrf
            <div class="card-body row g-3">
                <div class="col-md-4"><label class="form-label" for="group-category">Kategori</label><select class="form-select" id="group-category" name="category_id" required>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label" for="group-name">Nama kelompok</label><input class="form-control" id="group-name" name="name" required maxlength="150"></div>
                <div class="col-md-4"><label class="form-label" for="group-leader">Ketua</label><input class="form-control" id="group-leader" name="leader_name" maxlength="150"></div>
                <div class="col-md-4"><label class="form-label" for="group-phone">Telepon</label><input class="form-control" id="group-phone" name="phone" maxlength="30"></div>
                <div class="col-md-6"><label class="form-label" for="group-description">Deskripsi</label><input class="form-control" id="group-description" name="description" maxlength="500"></div>
                <div class="col-md-2"><label class="form-label" for="group-active">Status</label><select class="form-select" id="group-active" name="is_active"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
            </div>
            <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary" type="submit">Tambah kelompok</button></div>
        </form>
    </section>
    <section class="card">
        <div class="table-responsive"><table class="table card-table table-vcenter"><thead><tr><th>Nama</th><th>Kategori</th><th>Ketua</th><th>Status</th></tr></thead><tbody>@forelse ($groups as $group)<tr><td>{{ $group->name }}</td><td>{{ $group->category?->name }}</td><td>{{ $group->leader_name ?: '—' }}</td><td><span class="badge {{ $group->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $group->is_active ? 'Aktif' : 'Nonaktif' }}</span></td></tr>@empty<tr><td colspan="4" class="text-center text-secondary py-5">Belum ada kelompok penduduk.</td></tr>@endforelse</tbody></table></div>
    </section>
@endsection
