@extends('layouts.admin')

@section('title', 'Detail komentar')
@section('heading', 'Detail komentar')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">{{ $comment->article->title }}</h2>
            <div class="card-actions">
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/komentar">Kembali</a>
                <a class="btn btn-outline-primary" href="{{ $publicPath }}/artikel/{{ $comment->article->slug }}" target="_blank" rel="noopener">Lihat artikel</a>
            </div>
        </div>
        <div class="card-body">
            <article class="border-bottom pb-3 mb-3">
                <div class="fw-semibold">{{ $comment->author_name }}</div>
                <div class="text-secondary small">{{ $comment->created_at->format('d-m-Y H:i') }}</div>
                <p class="mt-2 mb-0" style="white-space: pre-wrap">{{ $comment->body }}</p>
            </article>
            @foreach ($comment->children as $reply)
                <article class="border-start ps-3 ms-3 mb-3">
                    <div class="fw-semibold">{{ $reply->author_name }} @if ($reply->is_admin_reply)<span class="badge bg-blue-lt">Admin</span>@endif</div>
                    <div class="text-secondary small">{{ $reply->created_at->format('d-m-Y H:i') }}</div>
                    <p class="mt-2 mb-0" style="white-space: pre-wrap">{{ $reply->body }}</p>
                </article>
            @endforeach
        </div>
        <div class="card-body border-top">
            <h3 class="h3">Balas komentar</h3>
            <form method="POST" action="{{ $adminPath }}/admin-web/komentar/{{ $comment->id }}/balas">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="body">Balasan</label>
                    <textarea class="form-control" id="body" name="body" rows="4" maxlength="5000" required>{{ old('body') }}</textarea>
                    @error('body')<div class="text-danger">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary" type="submit">Kirim balasan</button>
            </form>
        </div>
    </section>
@endsection
