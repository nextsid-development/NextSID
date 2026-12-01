@extends('layouts.admin')

@section('title', 'Teks Berjalan')
@section('heading', 'Teks Berjalan')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Informasi berjalan pada portal</h2>
            <div class="card-actions"><a class="btn btn-primary" href="{{ $adminPath }}/admin-web/teks-berjalan/create">Tambah teks</a></div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr><th>Pesan</th><th>Tujuan tautan</th><th>Status</th><th>Urutan</th><th><span class="visually-hidden">Aksi</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($tickers as $ticker)
                        <tr>
                            <td>{{ $ticker->text }}</td>
                            <td>
                                @if ($ticker->link_type === 'internal')
                                    Artikel: {{ $ticker->article?->title ?? 'Artikel tidak tersedia' }}
                                @elseif ($ticker->link_type === 'external')
                                    {{ $ticker->url }}
                                @else
                                    Tanpa tautan
                                @endif
                            </td>
                            <td><span class="badge {{ $ticker->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $ticker->is_active ? 'Aktif' : 'Tidak aktif' }}</span></td>
                            <td>{{ $ticker->sort_order }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $adminPath }}/admin-web/teks-berjalan/{{ $ticker->id }}/edit">Ubah</a>
                                    <form method="POST" action="{{ $adminPath }}/admin-web/teks-berjalan/{{ $ticker->id }}" onsubmit="return confirm('Hapus teks berjalan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada teks berjalan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($tickers->hasPages())
            <div class="card-footer">{{ $tickers->links() }}</div>
        @endif
    </section>
@endsection
