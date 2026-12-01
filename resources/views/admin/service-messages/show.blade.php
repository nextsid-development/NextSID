@extends('layouts.admin')

@section('title', 'Detail Kotak Pesan')
@section('heading', 'Detail Kotak Pesan')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <p><a href="{{ $adminPath }}/kotak-pesan">← Kembali ke Kotak Pesan</a></p>
    <section class="card mb-3">
        <div class="card-header">
            <h2 class="card-title">{{ $message->subject }}</h2>
            <div class="card-actions">
                <form method="POST" action="{{ $adminPath }}/kotak-pesan/{{ $message->id }}/arsip">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-outline-secondary btn-sm" type="submit">Arsipkan Pesan</button>
                </form>
            </div>
        </div>
        <div class="card-body">
            <dl class="row mb-3">
                <dt class="col-sm-3">Pengirim/Penerima</dt><dd class="col-sm-9">{{ $message->account->resident->name }}</dd>
                <dt class="col-sm-3">NIK</dt><dd class="col-sm-9">{{ $message->account->resident->nik }}</dd>
                <dt class="col-sm-3">Arah Pesan</dt><dd class="col-sm-9">{{ $message->sender_type === \App\Models\ResidentServiceMessage::SENDER_RESIDENT ? 'Dari warga' : 'Dari pemerintah desa' }}</dd>
                <dt class="col-sm-3">Dikirimkan Pada</dt><dd class="col-sm-9">{{ $message->created_at->format('d-m-Y H:i') }}</dd>
                <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ $message->is_read ? 'Sudah Dibaca' : 'Belum Dibaca' }}</dd>
            </dl>
            <hr>
            <div class="text-break">{!! nl2br(e($message->body)) !!}</div>
        </div>
    </section>
    <section class="card">
        <div class="card-header"><h2 class="card-title">Balas Pesan</h2></div>
        <form method="POST" action="{{ $adminPath }}/kotak-pesan/{{ $message->id }}/balas">
            @csrf
            <div class="card-body">
                <label class="form-label" for="reply-subject">Subjek</label>
                <input class="form-control mb-3" id="reply-subject" name="subject" maxlength="160" value="{{ old('subject', str_starts_with($message->subject, 'Re: ') ? $message->subject : 'Re: '.$message->subject) }}" required>
                <label class="form-label" for="reply-body">Pesan</label>
                <textarea class="form-control" id="reply-body" name="body" rows="6" maxlength="5000" required>{{ old('body') }}</textarea>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary" type="submit">Kirim Balasan</button></div>
        </form>
    </section>
@endsection
