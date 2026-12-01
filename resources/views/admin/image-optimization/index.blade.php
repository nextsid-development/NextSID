@extends('layouts.admin')

@section('title', 'Optimasi Gambar')
@section('heading', 'Optimasi Gambar')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <div class="alert alert-info" role="note">
        Gambar JPEG dan PNG di folder media desa diperiksa dan dapat diubah agar sisi terpanjang maksimal 880 px. Setiap perubahan menyimpan salinan asli privat yang dapat dipulihkan.
    </div>
    @if (! extension_loaded('gd'))
        <div class="alert alert-warning" role="alert">Ekstensi GD PHP belum aktif. Daftar gambar tetap dapat dilihat, tetapi optimasi tidak tersedia.</div>
    @endif
    <section class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr><th>Gambar</th><th>Dimensi</th><th>Ukuran</th><th>Status</th><th class="w-1">Tindakan</th></tr>
                </thead>
                <tbody>
                    @forelse ($imagePage['items'] as $image)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="{{ asset('storage/'.$image['path']) }}" alt="" style="max-width: 64px; max-height: 64px; object-fit: contain">
                                    <span>{{ $image['label'] }}</span>
                                </div>
                            </td>
                            <td>{{ $image['width'] && $image['height'] ? $image['width'].' × '.$image['height'].' px' : '—' }}</td>
                            <td>{{ number_format($image['bytes'] / 1024, 1, ',', '.') }} KB</td>
                            <td>{{ $image['status'] }}</td>
                            <td>
                                @if ($image['backup'])
                                    <form method="POST" action="{{ $adminPath }}/optimasi-gambar/{{ $image['token'] }}/restore">
                                        @csrf
                                        <button class="btn btn-outline-warning btn-sm" type="submit">Pulihkan asli</button>
                                    </form>
                                @elseif ($image['optimizable'])
                                    <form method="POST" action="{{ $adminPath }}/optimasi-gambar/{{ $image['token'] }}/optimize">
                                        @csrf
                                        <button class="btn btn-primary btn-sm" type="submit">Optimasi</button>
                                    </form>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada gambar di folder media desa yang didukung.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($imagePage['last_page'] > 1)
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span>Halaman {{ $imagePage['current_page'] }} dari {{ $imagePage['last_page'] }} · {{ $imagePage['total'] }} gambar</span>
                <div class="btn-list">
                    @if ($imagePage['current_page'] > 1)
                        <a class="btn btn-outline-secondary btn-sm" href="{{ $adminPath }}/optimasi-gambar?page={{ $imagePage['current_page'] - 1 }}">Sebelumnya</a>
                    @endif
                    @if ($imagePage['current_page'] < $imagePage['last_page'])
                        <a class="btn btn-outline-secondary btn-sm" href="{{ $adminPath }}/optimasi-gambar?page={{ $imagePage['current_page'] + 1 }}">Berikutnya</a>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
