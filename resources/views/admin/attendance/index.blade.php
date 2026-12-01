@extends('layouts.admin')

@section('title', 'Rekapitulasi kehadiran')
@section('heading', 'Rekapitulasi kehadiran')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <form class="d-flex flex-wrap align-items-end gap-2" method="GET" action="{{ $adminPath }}/rekapitulasi-kehadiran">
            <div>
                <label class="form-label" for="attendance-date">Tanggal rekap</label>
                <input class="form-control" id="attendance-date" name="date" type="date" value="{{ $date }}" required>
            </div>
            <button class="btn btn-primary" type="submit">Tampilkan</button>
        </form>
        <div class="d-flex gap-2">
            <span class="badge bg-blue-lt">Hadir: {{ $total }}</span>
            <span class="badge bg-green-lt">Sudah pulang: {{ $checkedOut }}</span>
        </div>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>Nama perangkat</th><th>Jabatan</th><th>Masuk</th><th>Pulang</th><th>Keterangan pulang</th></tr></thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>{{ $record->official_name }}</td>
                            <td>{{ $record->official_position }}</td>
                            <td>{{ $record->check_in_at->format('H:i') }}</td>
                            <td>{{ $record->check_out_at?->format('H:i') ?? 'Belum tercatat' }}</td>
                            <td>{{ $record->check_out_reason ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada data absensi untuk tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $records->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection
