@extends('layouts.admin')

@section('title', 'Permohonan Surat')
@section('heading', 'Permohonan Surat')

@section('content')
    <section class="card">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ $adminPath }}/permohonan-surat">
                <div class="row g-2">
                    <div class="col-md-4">
                        <select class="form-select" name="status" aria-label="Filter status">
                            <option value="">Semua status</option>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected((string) $status === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Terapkan</button></div>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Pemohon</th><th>NIK</th><th>Jenis surat</th><th>Tanggal</th><th>Status</th><th>Nomor surat</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($requests as $serviceRequest)
                        <tr>
                            <td>{{ $serviceRequest->account->resident->name }}</td>
                            <td>{{ $serviceRequest->account->resident->nik }}</td>
                            <td>{{ $serviceRequest->service_name }}</td>
                            <td>{{ $serviceRequest->created_at->format('d-m-Y H:i') }}</td>
                            <td><span class="badge bg-blue-lt">{{ $statuses[$serviceRequest->status] }}</span></td>
                            <td>
                                @if ($serviceRequest->issuedLetter)
                                    <a href="{{ $adminPath }}/surat/{{ $serviceRequest->issuedLetter->id }}">{{ $serviceRequest->issuedLetter->letter_number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/permohonan-surat/{{ $serviceRequest->id }}">Periksa</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-5">Belum ada permohonan surat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())<div class="card-footer">{{ $requests->links() }}</div>@endif
    </section>
@endsection
