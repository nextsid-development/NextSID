@extends('layouts.admin')

@section('title', 'Pengunjung')
@section('heading', 'Statistik pengunjung')

@section('content')
    @php
        $periodLabels = [
            'today' => 'Hari ini',
            'yesterday' => 'Kemarin',
            'week' => 'Minggu ini',
            'month' => 'Bulan ini',
            'year' => 'Tahun ini',
            'all' => 'Semua waktu',
        ];
    @endphp
    <section class="row row-cards mb-3" aria-label="Ringkasan kunjungan">
        @foreach ($summary as $key => $count)
            <div class="col-sm-6 col-lg-4">
                <a class="card card-link h-100 {{ $period === $key ? 'border-primary' : '' }}" href="{{ $adminPath }}/admin-web/pengunjung?period={{ $key }}">
                    <div class="card-body">
                        <div class="text-secondary">{{ $periodLabels[$key] }}</div>
                        <div class="h1 mb-0">{{ number_format($count, 0, ',', '.') }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Kunjungan — {{ $periodLabels[$period] }}</h2>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>{{ $period === 'all' ? 'Tahun' : ($period === 'year' ? 'Bulan' : 'Tanggal') }}</th><th class="text-end">Kunjungan</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr><td>{{ $row['label'] }}</td><td class="text-end">{{ number_format($row['visits'], 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-center text-secondary">Belum ada data kunjungan untuk periode ini.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><th>Total periode</th><th class="text-end">{{ number_format($total, 0, ',', '.') }}</th></tr></tfoot>
            </table>
        </div>
    </section>
    <p class="form-hint mt-3">Pengunjung dihitung satu kali per sesi desa per hari. Data alamat IP tidak disimpan.</p>
@endsection
