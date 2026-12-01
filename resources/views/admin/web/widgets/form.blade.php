@extends('layouts.admin')

@section('title', $editing ? 'Ubah widget khusus' : 'Tambah widget khusus')
@section('heading', $editing ? 'Ubah widget khusus' : 'Tambah widget khusus')

@section('content')
    <section class="card">
        <div class="card-header"><h2 class="card-title">Konten widget</h2></div>
        <form method="POST" enctype="multipart/form-data" action="{{ $editing ? $adminPath.'/admin-web/widget/'.$widget->id : $adminPath.'/admin-web/widget' }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">Periksa kembali data widget.</div>
                @endif
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label required" for="title">Judul widget</label>
                        <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $widget->title) }}" maxlength="100" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="sort_order">Urutan tampil</label>
                        <input class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order" type="number" min="0" max="1000000" value="{{ old('sort_order', $widget->sort_order ?? 0) }}" required>
                        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="content">Isi widget</label>
                        <textarea class="form-control @error('content') is-invalid @enderror" id="content" name="content" rows="6" maxlength="5000">{{ old('content', $widget->content) }}</textarea>
                        <div class="form-hint">Isi ditampilkan sebagai teks; HTML dan skrip tidak dijalankan.</div>
                        @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        @if ($widget->image_path)
                            <div class="mb-2"><img class="rounded img-fluid" src="{{ asset('storage/'.$widget->image_path) }}" alt="Gambar widget" style="max-height: 220px"></div>
                            <label class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                                <span class="form-check-label">Hapus gambar saat disimpan</span>
                            </label>
                        @endif
                        <label class="form-label" for="image">Gambar widget</label>
                        <input class="form-control @error('image') is-invalid @enderror" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.gif">
                        <div class="form-hint">JPG, PNG, atau GIF; ukuran maksimal 1 MB.</div>
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $widget->exists ? $widget->is_active : true))>
                            <span class="form-check-label">Tampilkan pada portal publik</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Simpan widget</button>
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/widget">Kembali</a>
            </div>
        </form>
    </section>
@endsection
