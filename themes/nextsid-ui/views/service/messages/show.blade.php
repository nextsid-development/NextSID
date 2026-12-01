@extends('layouts.app')

@section('title', 'Baca Pesan Layanan Mandiri')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-8">
            <div class="page-pretitle">Layanan warga</div>
            <h1 class="mb-3">Baca Pesan</h1>
            <section class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="card-title mb-0">{{ $message->subject }}</h2>
                    <span class="badge {{ $message->sender_type === \App\Models\ResidentServiceMessage::SENDER_VILLAGE ? 'bg-blue-lt' : 'bg-secondary-lt' }}">
                        {{ $message->sender_type === \App\Models\ResidentServiceMessage::SENDER_VILLAGE ? 'Pemerintah Desa' : 'Anda' }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="text-secondary small mb-3">{{ $message->created_at->format('d-m-Y H:i') }}</div>
                    <div class="text-break">{!! nl2br(e($message->body)) !!}</div>
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <a class="btn btn-outline-secondary" href="{{ $servicePath }}/{{ $message->sender_type === \App\Models\ResidentServiceMessage::SENDER_VILLAGE ? 'pesan-masuk' : 'pesan-keluar' }}">Kembali ke daftar pesan</a>
                    <a class="btn btn-primary" href="{{ $servicePath }}/pesan/tulis">Tulis Pesan</a>
                </div>
            </section>
        </div>
    </div>
@endsection
