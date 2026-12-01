@extends('layouts.admin')

@section('title', 'APBDes')
@section('heading', 'APBDes')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Ringkasan APB Desa</h2>
                <div class="text-secondary">Kelola anggaran dan realisasi Pendapatan, Belanja, serta Pembiayaan per tahun anggaran.</div>
            </div>
            <div class="card-actions">
                <a class="btn btn-primary" href="{{ $adminPath }}/apbdes/create">Tambah data APBDes</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th>Tahun</th>
                        <th>Kelompok</th>
                        <th>Anggaran</th>
                        <th>Realisasi</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        @php
                            $metadata = is_array($record->metadata) ? $record->metadata : [];
                            $budget = (int) ($metadata['budget'] ?? 0);
                            $realization = (int) ($metadata['realization'] ?? 0);
                        @endphp
                        <tr>
                            <td>{{ $metadata['year'] ?? '—' }}</td>
                            <td class="fw-medium">{{ $metadata['category'] ?? $record->title }}</td>
                            <td>Rp {{ number_format($budget, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($realization, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $record->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $record->is_active ? 'Ditampilkan' : 'Disembunyikan' }}</span></td>
                            <td class="text-end">
                                <div class="btn-list justify-content-end flex-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/apbdes/{{ $record->id }}/edit">Ubah</a>
                                    <form method="POST" action="{{ $adminPath }}/apbdes/{{ $record->id }}" onsubmit="return confirm('Hapus data APBDes ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada data APBDes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
