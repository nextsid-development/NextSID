@extends('layouts.admin')

@section('title', $editing ? 'Ubah artikel' : 'Tulis artikel')
@section('heading', $editing ? 'Ubah artikel' : 'Tulis artikel')

@section('content')
    <section class="card">
        <div class="card-header"><h2 class="card-title">Konten artikel</h2></div>
        <form method="POST" enctype="multipart/form-data" action="{{ $editing ? $adminPath.'/admin-web/artikel/'.$article->id : $adminPath.'/admin-web/artikel' }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">Periksa kembali data artikel yang ditandai.</div>
                @endif
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label required" for="title">Judul</label>
                        <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $article->title) }}" maxlength="200" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required" for="category_id">Kategori</label>
                        <select class="form-select @error('category_id') is-invalid @enderror" id="category_id" name="category_id" required>
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $article->category_id) === (string) $category->id)>{{ $category->option_label }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($categories->isEmpty())
                            <div class="form-hint">Aktifkan setidaknya satu kategori terlebih dahulu.</div>
                        @endif
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="slug">Slug URL</label>
                        <input class="form-control @error('slug') is-invalid @enderror" id="slug" name="slug" value="{{ old('slug', $article->slug) }}" maxlength="220" placeholder="Dibuat otomatis dari judul jika kosong">
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="status">Status</label>
                        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                            <option value="draft" @selected(old('status', $article->status) === 'draft')>Draf</option>
                            <option value="published" @selected(old('status', $article->status) === 'published')>Terbit / jadwalkan</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="excerpt">Ringkasan</label>
                        <textarea class="form-control @error('excerpt') is-invalid @enderror" id="excerpt" name="excerpt" rows="2" maxlength="500">{{ old('excerpt', $article->excerpt) }}</textarea>
                        @error('excerpt')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="image">Gambar utama</label>
                        @if ($article->image_path)
                            <div class="mb-2">
                                <img class="rounded img-fluid" src="{{ asset('storage/'.$article->image_path) }}" alt="Gambar utama artikel" style="max-height: 260px">
                            </div>
                            <label class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                                <span class="form-check-label">Hapus gambar utama saat disimpan</span>
                            </label>
                        @endif
                        <input class="form-control @error('image') is-invalid @enderror" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.gif,.webp">
                        <div class="form-hint">Format JPG, PNG, GIF, atau WebP; ukuran maksimal 4 MB. Gambar digunakan untuk slider dan kartu artikel.</div>
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label required" for="body">Isi artikel</label>
                        <textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body" rows="20" maxlength="100000" required data-article-editor data-editor-base-url="{{ asset('build/editor42') }}">{{ old('body', $article->body) }}</textarea>
                        <div class="form-hint">Gunakan bilah alat untuk mengatur format artikel. HTML berbahaya akan dibersihkan saat disimpan.</div>
                        <p class="form-hint mb-0" data-article-editor-status role="status" aria-live="polite">Editor sedang dimuat. Jika editor tidak tersedia, isi artikel tetap dapat ditulis sebagai teks.</p>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="published_at">Waktu terbit</label>
                        <input class="form-control @error('published_at') is-invalid @enderror" id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}">
                        <div class="form-hint">Kosongkan untuk menerbitkan sekarang. Waktu mendatang akan dijadwalkan.</div>
                        @error('published_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 d-flex flex-column justify-content-center gap-2">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $article->is_featured))>
                            <span class="form-check-label">Tampilkan sebagai artikel pilihan di beranda</span>
                        </label>
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="comments_enabled" value="1" @checked(old('comments_enabled', $article->exists ? $article->comments_enabled : true))>
                            <span class="form-check-label">Izinkan komentar (fitur komentar publik belum aktif)</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit" @disabled($categories->isEmpty())>Simpan artikel</button>
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/artikel">Kembali</a>
            </div>
        </form>
    </section>
@endsection
