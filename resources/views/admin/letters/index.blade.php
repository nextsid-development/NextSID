@extends('layouts.admin')

@section('title', 'Layanan surat')
@section('heading', 'Layanan surat')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @error('status')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Arsip surat</h2>
            <div class="card-actions">
                <a class="btn btn-primary" href="{{ $adminPath }}/surat/create">Buat draf surat</a>
            </div>
        </div>
        <div class="card-body border-bottom py-3">
            <form method="GET" action="{{ $adminPath }}/surat">
                <div class="row g-2">
                    <div class="col-md">
                        <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Cari nomor, jenis, nama, atau NIK" aria-label="Cari arsip surat">
                    </div>
                    <div class="col-md-auto">
                        <select class="form-select" name="status" aria-label="Filter status surat">
                            <option value="">Semua status</option>
                            <option value="draft" @selected($status === 'draft')>Draf</option>
                            <option value="issued" @selected($status === 'issued')>Terbit</option>
                            <option value="cancelled" @selected($status === 'cancelled')>Dibatalkan</option>
                        </select>
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Terapkan</button></div>
                    @if ($search !== '' || $status !== null)
                        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ $adminPath }}/surat">Reset</a></div>
                    @endif
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Nomor surat</th>
                        <th>Jenis / keperluan</th>
                        <th>Penduduk</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($letters as $letter)
                        <tr>
                            <td>{{ $letter->letter_number }}</td>
                            <td>
                                <div>{{ $letter->letter_type }}</div>
                                <div class="small text-secondary">{{ $letter->subject }}</div>
                            </td>
                            <td>
                                <div>{{ $letter->resident->name }}</div>
                                <div class="small text-secondary">{{ $letter->resident->nik }}</div>
                            </td>
                            <td>{{ $letter->letter_date->format('d-m-Y') }}</td>
                            <td>
                                @php
                                    $statusLabels = ['draft' => 'Draf', 'issued' => 'Terbit', 'cancelled' => 'Dibatalkan'];
                                    $statusClasses = ['draft' => 'bg-yellow-lt', 'issued' => 'bg-green-lt', 'cancelled' => 'bg-red-lt'];
                                @endphp
                                <span class="badge {{ $statusClasses[$letter->status] ?? 'bg-secondary-lt' }}">
                                    {{ $statusLabels[$letter->status] ?? $letter->status }}
                                </span>
                            </td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/surat/{{ $letter->id }}">Buka</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">{{ $search !== '' || $status !== null ? 'Tidak ada surat yang cocok dengan filter.' : 'Belum ada arsip surat.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($letters->hasPages())
            <div class="card-footer d-flex align-items-center">
                <p class="m-0 text-secondary">Menampilkan {{ $letters->firstItem() }}–{{ $letters->lastItem() }} dari {{ $letters->total() }} surat</p>
                <div class="ms-auto">{{ $letters->links() }}</div>
            </div>
        @endif
    </section>
@endsection
