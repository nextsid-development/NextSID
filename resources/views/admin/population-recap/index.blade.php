@extends('layouts.admin')

@section('title', 'Buku Rekapitulasi Jumlah Penduduk')
@section('heading', 'Buku Rekapitulasi Jumlah Penduduk')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
        <p class="text-secondary mb-0">Rekapitulasi dihitung dari data penduduk aktif per {{ $asOfDate->format('d-m-Y') }}.</p>
        <button class="btn btn-outline-primary" type="button" onclick="window.print()">Cetak laporan</button>
    </div>

    <div class="row row-cards mb-3">
        <div class="col-sm-6 col-lg-4">
            <section class="card">
                <div class="card-body">
                    <div class="subheader">Penduduk aktif</div>
                    <div class="h1 mb-0">{{ number_format($residentCounts['active'], 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-sm-6 col-lg-4">
            <section class="card">
                <div class="card-body">
                    <div class="subheader">Data tidak aktif</div>
                    <div class="h1 mb-0">{{ number_format($residentCounts['inactive'], 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
        <div class="col-sm-6 col-lg-4">
            <section class="card">
                <div class="card-body">
                    <div class="subheader">Jumlah seluruh data</div>
                    <div class="h1 mb-0">{{ number_format($residentCounts['total'], 0, ',', '.') }}</div>
                </div>
            </section>
        </div>
    </div>

    <div class="row row-cards">
        <div class="col-lg-6">
            <section class="card h-100">
                <div class="card-header">
                    <h2 class="card-title">Penduduk aktif menurut jenis kelamin</h2>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead>
                            <tr><th>Jenis kelamin</th><th class="text-end">Jumlah</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($genderCounts as $gender => $count)
                                <tr><td>{{ $gender }}</td><td class="text-end">{{ number_format($count, 0, ',', '.') }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="card h-100">
                <div class="card-header">
                    <h2 class="card-title">Penduduk aktif menurut kelompok umur</h2>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead>
                            <tr><th>Kelompok umur</th><th class="text-end">Jumlah</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($ageGroups as $ageGroup => $count)
                                <tr><td>{{ $ageGroup }}</td><td class="text-end">{{ number_format($count, 0, ',', '.') }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-12">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Penduduk aktif menurut dusun</h2>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead>
                            <tr><th>Dusun</th><th class="text-end">Jumlah penduduk</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($dusunCounts as $dusun => $count)
                                <tr><td>{{ $dusun }}</td><td class="text-end">{{ number_format($count, 0, ',', '.') }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-secondary py-4">Belum ada data penduduk aktif.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection
