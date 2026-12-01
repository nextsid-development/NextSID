@extends('layouts.admin')

@section('title', $supplement->name)
@section('heading', $supplement->name)

@section('content')
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <section class="card mb-3">
        <div class="card-header"><h2 class="card-title">Tambah anggota suplemen</h2></div>
        <form method="POST" action="{{ $adminPath }}/data-suplemen/{{ $supplement->id }}/anggota">
            @csrf
            <div class="card-body row g-3">
                <div class="col-md-4"><label class="form-label" for="resident-id">ID penduduk</label><input class="form-control" id="resident-id" name="resident_id" type="number" min="1" required></div>
                <div class="col-md-8"><label class="form-label" for="member-note">Catatan</label><input class="form-control" id="member-note" name="note" maxlength="500"></div>
            </div>
            <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary" type="submit">Tambah anggota</button></div>
        </form>
    </section>
    <section class="card"><div class="table-responsive"><table class="table card-table table-vcenter"><thead><tr><th>Nama</th><th>NIK</th><th>Catatan</th><th class="text-end">Aksi</th></tr></thead><tbody>@forelse ($members as $member)<tr><td>{{ $member->name }}</td><td>{{ $member->nik }}</td><td>{{ $member->pivot->note ?: '—' }}</td><td class="text-end"><form method="POST" action="{{ $adminPath }}/data-suplemen/{{ $supplement->id }}/anggota/{{ $member->id }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Keluarkan</button></form></td></tr>@empty<tr><td colspan="4" class="text-center text-secondary py-5">Belum ada anggota.</td></tr>@endforelse</tbody></table></div></section>
@endsection
