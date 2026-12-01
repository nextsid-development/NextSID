@extends('layouts.admin')

@section('title', 'Kotak Pesan')
@section('heading', 'Kotak Pesan')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Pesan Layanan Mandiri</h2>
            <div class="card-actions"><a class="btn btn-primary" href="{{ $adminPath }}/kotak-pesan/tulis">Tulis Pesan</a></div>
        </div>
        <div class="card-body border-bottom">
            <div class="btn-list mb-3">
                <a class="btn {{ $box === 'inbox' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ $adminPath }}/kotak-pesan?box=inbox">Pesan Masuk</a>
                <a class="btn {{ $box === 'outbox' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ $adminPath }}/kotak-pesan?box=outbox">Pesan Keluar</a>
                <a class="btn {{ $box === 'archived' ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ $adminPath }}/kotak-pesan?box=archived">Arsip</a>
            </div>
            <form method="GET" action="{{ $adminPath }}/kotak-pesan">
                <input type="hidden" name="box" value="{{ $box }}">
                <div class="row g-2">
                    <div class="col-md">
                        <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Cari nama, NIK, subjek, atau isi pesan">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status" aria-label="Filter status baca">
                            <option value="">Semua status</option>
                            <option value="unread" @selected($status === 'unread')>Belum Dibaca</option>
                            <option value="read" @selected($status === 'read')>Sudah Dibaca</option>
                        </select>
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Terapkan</button></div>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>{{ $box === 'outbox' ? 'Penerima' : 'Pengirim' }}</th><th>NIK</th><th>Subjek Pesan</th><th>Status Pesan</th><th>Dikirimkan Pada</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($messages as $message)
                        <tr>
                            <td>{{ $message->account->resident->name }}</td>
                            <td>{{ $message->account->resident->nik }}</td>
                            <td>{{ $message->subject }}</td>
                            <td>
                                <span class="badge {{ $message->is_read ? 'bg-green-lt' : 'bg-yellow-lt' }}">
                                    {{ $message->is_read ? 'Sudah Dibaca' : 'Belum Dibaca' }}
                                </span>
                            </td>
                            <td>{{ $message->created_at->format('d-m-Y H:i') }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ $adminPath }}/kotak-pesan/{{ $message->id }}">Lihat Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada pesan yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($messages->hasPages())
            <div class="card-footer">{{ $messages->links() }}</div>
        @endif
    </section>
@endsection
