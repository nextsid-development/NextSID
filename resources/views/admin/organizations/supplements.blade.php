@extends('layouts.admin')

@section('title', 'Data suplemen')
@section('heading', 'Data suplemen')

@section('content')
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <section class="card mb-3">
        <div class="card-header"><h2 class="card-title">Tambah data suplemen</h2></div>
        <form method="POST" action="{{ $adminPath }}/data-suplemen">
            @csrf
            <div class="card-body row g-3">
                <div class="col-md-5"><label class="form-label" for="supplement-name">Nama</label><input class="form-control" id="supplement-name" name="name" required maxlength="150"></div>
                <div class="col-md-5"><label class="form-label" for="supplement-description">Deskripsi</label><input class="form-control" id="supplement-description" name="description" maxlength="500"></div>
                <div class="col-md-2"><label class="form-label" for="supplement-active">Status</label><select class="form-select" id="supplement-active" name="is_active"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
            </div>
            <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary" type="submit">Tambah suplemen</button></div>
        </form>
    </section>
    <section class="card"><div class="table-responsive"><table class="table card-table table-vcenter"><thead><tr><th>Nama</th><th>Jumlah anggota</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>@forelse ($supplements as $supplement)<tr><td>{{ $supplement->name }}</td><td>{{ $supplement->residents_count }}</td><td><span class="badge {{ $supplement->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $supplement->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/data-suplemen/{{ $supplement->id }}">Kelola anggota</a></td></tr>@empty<tr><td colspan="4" class="text-center text-secondary py-5">Belum ada data suplemen.</td></tr>@endforelse</tbody></table></div></section>
@endsection
