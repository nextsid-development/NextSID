@extends('layouts.admin')

@section('title', $editing ? 'Ubah teks berjalan' : 'Tambah teks berjalan')
@section('heading', $editing ? 'Ubah teks berjalan' : 'Tambah teks berjalan')

@section('content')
    <section class="card">
        <div class="card-header"><h2 class="card-title">Pesan informasi berjalan</h2></div>
        <form method="POST" action="{{ $editing ? $adminPath.'/admin-web/teks-berjalan/'.$ticker->id : $adminPath.'/admin-web/teks-berjalan' }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label required" for="text">Teks</label>
                        <textarea class="form-control @error('text') is-invalid @enderror" id="text" name="text" rows="3" maxlength="1000" required>{{ old('text', $ticker->text) }}</textarea>
                        @error('text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required" for="link_type">Jenis tautan</label>
                        <select class="form-select @error('link_type') is-invalid @enderror" id="link_type" name="link_type" required>
                            <option value="none" @selected(old('link_type', $ticker->link_type ?: 'none') === 'none')>Tanpa tautan</option>
                            <option value="internal" @selected(old('link_type', $ticker->link_type) === 'internal')>Artikel desa</option>
                            <option value="external" @selected(old('link_type', $ticker->link_type) === 'external')>URL eksternal</option>
                        </select>
                        @error('link_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="article_id">Artikel tujuan</label>
                        <select class="form-select @error('article_id') is-invalid @enderror" id="article_id" name="article_id">
                            <option value="">Pilih artikel yang sedang terbit</option>
                            @foreach ($articles as $article)
                                <option value="{{ $article->id }}" @selected((string) old('article_id', $ticker->article_id) === (string) $article->id)>{{ $article->title }}{{ $article->status === 'published' && $article->published_at?->isFuture() ? ' (terjadwal)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('article_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="url">URL eksternal</label>
                        <input class="form-control @error('url') is-invalid @enderror" id="url" name="url" type="url" value="{{ old('url', $ticker->url) }}" maxlength="500" placeholder="https://...">
                        @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="sort_order">Urutan tampil</label>
                        <input class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order" type="number" min="0" max="1000000" value="{{ old('sort_order', $ticker->sort_order ?? 0) }}" required>
                        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $ticker->exists ? $ticker->is_active : true))>
                            <span class="form-check-label">Tampilkan pada portal publik</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/teks-berjalan">Kembali</a>
            </div>
        </form>
    </section>
@endsection
