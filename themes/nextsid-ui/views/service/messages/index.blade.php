@extends('layouts.app')

@section('title', $title.' Layanan Mandiri')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-10">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <div class="page-pretitle">Layanan warga</div>
                    <h1 class="mb-0">{{ $title }}</h1>
                </div>
                <a class="btn btn-primary" href="{{ $servicePath }}/pesan/tulis">Tulis Pesan</a>
            </div>

            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif

            <div class="btn-list mb-3">
                <a class="btn {{ $folder === 'inbox' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ $servicePath }}/pesan-masuk">Pesan Masuk</a>
                <a class="btn {{ $folder === 'outbox' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ $servicePath }}/pesan-keluar">Pesan Keluar</a>
                <a class="btn btn-outline-secondary" href="{{ $servicePath }}/beranda">Beranda Layanan</a>
            </div>

            <section class="card">
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>Subjek Pesan</th><th>Status Pesan</th><th>Dikirimkan Pada</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            @forelse ($messages as $message)
                                <tr>
                                    <td class="{{ $folder === 'inbox' && ! $message->is_read ? 'fw-bold' : '' }}">{{ $message->subject }}</td>
                                    <td>
                                        <span class="badge {{ $message->is_read ? 'bg-green-lt' : 'bg-yellow-lt' }}">
                                            {{ $message->is_read ? 'Sudah Dibaca' : 'Belum Dibaca' }}
                                        </span>
                                    </td>
                                    <td>{{ $message->created_at->format('d-m-Y H:i') }}</td>
                                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ $servicePath }}/pesan/{{ $message->id }}">Baca Pesan</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-secondary py-5">Belum ada pesan {{ $folder === 'inbox' ? 'masuk' : 'keluar' }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($messages->hasPages())
                    <div class="card-footer">{{ $messages->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection
