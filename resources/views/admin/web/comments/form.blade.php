@extends('layouts.admin')

@section('title', 'Ubah komentar')
@section('heading', 'Ubah komentar')

@section('content')
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Kelola komentar</h2>
            <div class="card-actions"><a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/komentar">Kembali</a></div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ $adminPath }}/admin-web/komentar/{{ $comment->id }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label" for="author_name">Nama pengirim</label>
                    <input class="form-control" id="author_name" name="author_name" value="{{ old('author_name', $comment->author_name) }}" maxlength="80" required>
                    @error('author_name')<div class="text-danger">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="author_email">Email</label>
                    <input class="form-control" id="author_email" name="author_email" type="email" value="{{ old('author_email', $comment->author_email) }}" maxlength="254">
                    @error('author_email')<div class="text-danger">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="author_phone">No. HP</label>
                    <input class="form-control" id="author_phone" name="author_phone" value="{{ old('author_phone', $comment->author_phone) }}" maxlength="32">
                    @error('author_phone')<div class="text-danger">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="body">Komentar</label>
                    <textarea class="form-control" id="body" name="body" rows="6" maxlength="5000" required>{{ old('body', $comment->body) }}</textarea>
                    @error('body')<div class="text-danger">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="pending" @selected(old('status', $comment->status) === 'pending')>Menunggu moderasi</option>
                        <option value="approved" @selected(old('status', $comment->status) === 'approved')>Aktif</option>
                        <option value="hidden" @selected(old('status', $comment->status) === 'hidden')>Tidak aktif</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Simpan</button>
            </form>
        </div>
    </section>
@endsection
