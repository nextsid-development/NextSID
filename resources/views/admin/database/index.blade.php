@extends('layouts.admin')

@section('title', 'Database desa')
@section('heading', 'Database desa')

@section('content')
    <section class="card mb-3">
        <div class="card-header">
            <div>
                <h2 class="card-title">Cadangan database tenant</h2>
                <div class="text-secondary">Database aktif: <code>{{ $database }}</code></div>
            </div>
            <div class="card-actions">
                <a class="btn btn-primary" href="{{ $adminPath }}/database/cadangan">Unduh cadangan SQL</a>
            </div>
        </div>
        <div class="card-body">
            <div class="alert alert-warning mb-0">
                Cadangan hanya boleh disimpan di lokasi aman. Pemulihan database sengaja tidak disediakan pada antarmuka untuk mencegah kerusakan lintas tenant.
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Ringkasan tabel</h2>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Tabel</th><th class="text-end">Jumlah baris</th></tr></thead>
                <tbody>
                    @foreach ($tableNames as $tableName)
                        <tr>
                            <td><code>{{ $tableName }}</code></td>
                            <td class="text-end">{{ number_format($counts[$tableName] ?? 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
