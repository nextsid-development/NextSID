@extends('layouts.admin')

@section('title', 'Pembangunan Desa')
@section('heading', 'Pembangunan Desa')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-secondary mb-0">Kelola rencana dan kegiatan pembangunan desa, sumber dana, anggaran, lokasi, serta dokumentasi progres.</p>
        <a class="btn btn-primary" href="{{ $adminPath }}/bumindes-kegiatan-pembangunan/create">Tambah kegiatan pembangunan</a>
    </div>

    <section class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr><th>Tahun</th><th>Kegiatan</th><th>Lokasi</th><th>Anggaran</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>{{ data_get($record->metadata, 'tahun_anggaran', $record->record_date?->format('Y')) }}</td>
                            <td>
                                <div class="fw-medium">{{ $record->title }}</div>
                                @if ($record->description)<div class="text-secondary small">{{ Str::limit($record->description, 110) }}</div>@endif
                            </td>
                            <td>{{ data_get($record->metadata, 'lokasi') ?: '—' }}</td>
                            <td>Rp {{ number_format((int) data_get($record->metadata, 'anggaran', 0), 0, ',', '.') }}</td>
                            <td><span class="badge {{ $record->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $record->is_active ? 'Ditampilkan' : 'Disembunyikan' }}</span></td>
                            <td class="text-end">
                                <div class="btn-list justify-content-end flex-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/bumindes-kegiatan-pembangunan/{{ $record->id }}/edit">Ubah</a>
                                    <form method="POST" action="{{ $adminPath }}/bumindes-kegiatan-pembangunan/{{ $record->id }}" onsubmit="return confirm('Hapus kegiatan pembangunan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada data pembangunan desa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="card-footer">{{ $records->links() }}</div>
        @endif
    </section>
@endsection
