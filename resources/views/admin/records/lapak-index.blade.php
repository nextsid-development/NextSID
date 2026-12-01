@extends('layouts.admin')

@section('title', 'Produk lapak')
@section('heading', 'Produk lapak')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-secondary mb-0">Kelola produk warga, hubungkan pelapak dengan data penduduk, dan atur informasi kontak atau lokasi yang boleh ditampilkan ke publik.</p>
        <a class="btn btn-primary" href="{{ $adminPath }}/lapak/produk/create">Tambah produk</a>
    </div>

    <section class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>Produk</th><th>Pelapak</th><th>Kategori</th><th>Harga</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>
                                <div class="fw-medium">{{ $record->title }}</div>
                                @if ($record->description)<div class="text-secondary small">{{ Str::limit($record->description, 100) }}</div>@endif
                            </td>
                            <td>
                                @if ($record->resident)
                                    <div>{{ $record->resident->name }}</div>
                                    <small class="text-secondary">
                                        {{ $record->resident->serviceAccount ? 'Terdaftar Layanan Mandiri' : 'Belum terdaftar Layanan Mandiri' }}
                                    </small>
                                @else
                                    <span class="text-secondary">Belum dihubungkan</span>
                                @endif
                            </td>
                            <td>{{ data_get($record->metadata, 'category') ?: '—' }}</td>
                            <td>
                                @if (is_numeric(data_get($record->metadata, 'price')))
                                    Rp {{ number_format((float) data_get($record->metadata, 'price'), 0, ',', '.') }}
                                    <small class="text-secondary">/ {{ data_get($record->metadata, 'unit', 'produk') }}</small>
                                @else
                                    —
                                @endif
                            </td>
                            <td><span class="badge {{ $record->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $record->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/lapak/produk/{{ $record->id }}/edit">Ubah</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ rtrim((string) request()->attributes->get('village_home_path'), '/') }}/lapak/{{ $record->id }}" target="_blank" rel="noopener noreferrer">Lihat</a>
                                    <form method="POST" action="{{ $adminPath }}/lapak/produk/{{ $record->id }}" onsubmit="return confirm('Hapus produk ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada produk lapak. Tambahkan produk untuk mulai menampilkan Lapak Warga.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="card-footer">{{ $records->links() }}</div>
        @endif
    </section>
@endsection
