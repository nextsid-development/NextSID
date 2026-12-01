@extends('layouts.admin')

@section('title', $title)
@section('heading', $title)

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="card mb-3">
        <div class="card-header"><h2 class="card-title">Tambah {{ strtolower($title) }}</h2></div>
        <form method="POST" action="{{ $adminPath }}/arsip/{{ $type }}">
            @csrf
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label" for="record-code">Kode/Nomor</label>
                    <input class="form-control" id="record-code" name="code" maxlength="100">
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="record-title">Nama/Judul</label>
                    <input class="form-control" id="record-title" name="title" maxlength="255" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="record-date">Tanggal</label>
                    <input class="form-control" id="record-date" name="record_date" type="date">
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="record-order">Urutan</label>
                    <input class="form-control" id="record-order" name="sort_order" type="number" min="0" value="0">
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="record-active">Status</label>
                    <select class="form-select" id="record-active" name="is_active">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="record-description">Keterangan</label>
                    <textarea class="form-control" id="record-description" name="description" rows="3" maxlength="5000"></textarea>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button class="btn btn-primary" type="submit">Simpan</button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Nomor</th><th>Nama/Judul</th><th>Tanggal</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>{{ $record->code ?: '—' }}</td>
                            <td>
                                <div class="fw-medium">{{ $record->title }}</div>
                                @if ($record->description)<div class="text-secondary small">{{ Str::limit($record->description, 120) }}</div>@endif
                            </td>
                            <td>{{ $record->record_date?->format('d-m-Y') ?: '—' }}</td>
                            <td><span class="badge {{ $record->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $record->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-end">
                                <form method="POST" action="{{ $adminPath }}/arsip/{{ $type }}/{{ $record->id }}" onsubmit="return confirm('Hapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada data {{ strtolower($title) }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="card-footer">{{ $records->links() }}</div>
        @endif
    </section>
@endsection
