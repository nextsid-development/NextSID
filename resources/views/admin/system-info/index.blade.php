@extends('layouts.admin')

@section('title', 'Info Sistem')
@section('heading', 'Info Sistem')

@section('content')
    <div class="alert alert-info" role="note">
        Informasi diagnostik ini hanya dapat dibuka administrator desa. Kredensial database, APP_KEY, dan rahasia environment tidak ditampilkan.
    </div>

    <section class="card mb-3">
        <div class="card-header"><h2 class="card-title">Versi dan konfigurasi runtime</h2></div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <tbody>
                    <tr><th>NextSID</th><td>{{ $system['nextsid'] }}</td></tr>
                    <tr><th>Laravel</th><td>{{ $system['laravel'] }}</td></tr>
                    <tr><th>PHP</th><td>{{ $system['php'] }}</td></tr>
                    <tr><th>Lingkungan</th><td>{{ $system['environment'] }}</td></tr>
                    <tr><th>Mode debug</th><td>{{ $system['debug'] }}</td></tr>
                    <tr><th>Zona waktu</th><td>{{ $system['timezone'] }}</td></tr>
                    <tr><th>Driver database tenant</th><td>{{ $system['database_driver'] }}</td></tr>
                    <tr><th>Versi server database</th><td>{{ $system['database_server'] }}</td></tr>
                    <tr><th>Batas memori PHP</th><td>{{ $system['memory_limit'] }}</td></tr>
                    <tr><th>Batas unggah</th><td>{{ $system['upload_max_filesize'] }}</td></tr>
                    <tr><th>Batas POST</th><td>{{ $system['post_max_size'] }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card mb-3">
        <div class="card-header"><h2 class="card-title">Kebutuhan ekstensi PHP</h2></div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Ekstensi</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($extensions as $extension)
                        <tr>
                            <td><code>{{ $extension['name'] }}</code></td>
                            <td>
                                @if ($extension['available'])
                                    <span class="badge bg-green-lt">Aktif</span>
                                @else
                                    <span class="badge bg-red-lt">Tidak ditemukan</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-header"><h2 class="card-title">Akses direktori aplikasi</h2></div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Direktori</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($directories as $label => $path)
                        <tr>
                            <td>{{ $label }}</td>
                            <td>
                                @if (is_dir($path) && is_readable($path) && is_writable($path))
                                    <span class="badge bg-green-lt">Dapat dibaca dan ditulis</span>
                                @else
                                    <span class="badge bg-yellow-lt">Periksa izin direktori</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <p class="form-hint mt-3">
        Log, pembersihan cache, perbaikan izin, dan pemindaian integritas belum tersedia di halaman ini. Tindakan pemeliharaan akan ditambahkan setelah dapat dibatasi dengan aman per tenant dan hak administrator.
    </p>
@endsection
