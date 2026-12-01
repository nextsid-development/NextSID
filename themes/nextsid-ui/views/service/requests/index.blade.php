@extends('layouts.app')

@section('title', 'Permohonan Surat')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-10">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <div class="page-pretitle">Layanan warga · {{ $village['name'] }}</div>
                    <h1 class="mb-0">Permohonan Surat</h1>
                </div>
                <div class="btn-list">
                    <a class="btn btn-outline-secondary" href="{{ $servicePath }}/beranda">Beranda Layanan</a>
                    <a class="btn btn-primary" href="{{ $servicePath }}/permohonan/buat">Buat permohonan</a>
                </div>
            </div>

            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            <section class="card">
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>Jenis surat</th><th>Tanggal permohonan</th><th>Status</th><th>Nomor surat</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            @forelse ($requests as $serviceRequest)
                                <tr>
                                    <td>{{ $serviceRequest->service_name }}</td>
                                    <td>{{ $serviceRequest->created_at->format('d-m-Y H:i') }}</td>
                                    <td><span class="badge bg-blue-lt">{{ $statuses[$serviceRequest->status] }}</span></td>
                                    <td>{{ $serviceRequest->issuedLetter?->letter_number ?? '—' }}</td>
                                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ $servicePath }}/permohonan/{{ $serviceRequest->id }}">Lihat</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada permohonan surat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($requests->hasPages())<div class="card-footer">{{ $requests->links() }}</div>@endif
            </section>
        </div>
    </div>
@endsection
