@extends('layouts.admin')

@section('title', $editing ? 'Ubah album' : 'Tambah album')
@section('heading', $editing ? 'Ubah album galeri' : 'Tambah album galeri')

@section('content')
    <section class="card">
        <div class="card-header"><h2 class="card-title">Informasi album</h2></div>
        <form method="POST" action="{{ $editing ? $adminPath.'/admin-web/galeri/'.$album->id : $adminPath.'/admin-web/galeri' }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label required" for="title">Nama album</label>
                        <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $album->title) }}" maxlength="120" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="slug">Slug URL</label>
                        <input class="form-control @error('slug') is-invalid @enderror" id="slug" name="slug" value="{{ old('slug', $album->slug) }}" maxlength="160" placeholder="Dibuat otomatis dari nama album">
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Keterangan</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" maxlength="2000">{{ old('description', $album->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="sort_order">Urutan tampil</label>
                        <input class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order" type="number" min="0" max="1000000" value="{{ old('sort_order', $album->sort_order ?? 0) }}" required>
                        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $album->exists ? $album->is_active : true))>
                            <span class="form-check-label">Tampilkan pada portal publik</span>
                        </label>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $album->is_featured))>
                            <span class="form-check-label">Tandai sebagai album pilihan</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Simpan album</button>
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/galeri">Kembali</a>
            </div>
        </form>
    </section>
@endsection
