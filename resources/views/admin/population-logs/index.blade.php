@extends('layouts.admin')

@section('title', 'Log penduduk')
@section('heading', 'Log penduduk')

@section('content')
    <section class="card">
        <div class="card-header">
            <form method="GET" action="{{ $adminPath }}/log-penduduk" class="row g-2 w-100">
                <div class="col"><input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Cari tindakan, NIK, atau nama penduduk"></div>
                <div class="col-auto"><button class="btn btn-primary" type="submit">Cari</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Waktu</th><th>Tindakan</th><th>Penduduk</th><th>Keterangan</th><th>Pelaksana</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->created_at->format('d-m-Y H:i') }}</td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->resident?->name ?: '—' }}</td>
                            <td>{{ $log->description }}</td>
                            <td>{{ $log->performed_by ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada log penduduk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif
    </section>
@endsection
