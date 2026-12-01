@extends('layouts.admin')

@section('title', 'Pendaftar Layanan Mandiri')
@section('heading', 'Pendaftar Layanan Mandiri')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <section class="card">
        <div class="card-header"><h2 class="card-title">Antrian pemeriksaan warga</h2></div>
        <div class="card-body border-bottom">
            <form method="GET" action="{{ $adminPath }}/pendaftar-layanan-mandiri">
                <div class="row g-2">
                    <div class="col-md">
                        <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau NIK">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status" aria-label="Filter status">
                            <option value="">Semua status</option>
                            @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $value => $label)
                                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Terapkan</button></div>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Nama warga</th><th>NIK</th><th>Email</th><th>Tanggal daftar</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>{{ $account->resident->name }}</td>
                            <td>{{ $account->resident->nik }}</td>
                            <td>{{ $account->email }}</td>
                            <td>{{ $account->created_at->format('d-m-Y H:i') }}</td>
                            <td>
                                <span class="badge {{ ['pending' => 'bg-yellow-lt', 'approved' => 'bg-green-lt', 'rejected' => 'bg-red-lt'][$account->status] }}">
                                    {{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$account->status] }}
                                </span>
                            </td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/pendaftar-layanan-mandiri/{{ $account->id }}">Periksa</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada pendaftaran yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($accounts->hasPages())
            <div class="card-footer">{{ $accounts->links() }}</div>
        @endif
    </section>
@endsection
