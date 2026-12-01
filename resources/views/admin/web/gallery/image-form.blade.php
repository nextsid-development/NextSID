@extends('layouts.admin')

@section('title', $editing ? 'Ubah foto' : 'Tambah foto')
@section('heading', $editing ? 'Ubah foto galeri' : 'Tambah foto galeri')

@section('content')
    <section class="card">
        <div class="card-header"><h2 class="card-title">{{ $album->title }}</h2></div>
        <form method="POST" enctype="multipart/form-data" action="{{ $editing ? $adminPath.'/admin-web/galeri/'.$album->id.'/foto/'.$image->id : $adminPath.'/admin-web/galeri/'.$album->id.'/foto' }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">Periksa kembali informasi foto.</div>
                @endif
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label required" for="title">Nama foto</label>
                        <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $image->title) }}" maxlength="120" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required" for="source_type">Jenis sumber</label>
                        <select class="form-select @error('source_type') is-invalid @enderror" id="source_type" name="source_type" required>
                            <option value="upload" @selected(old('source_type', $image->source_type) === 'upload')>Unggah berkas</option>
                            <option value="url" @selected(old('source_type', $image->source_type) === 'url')>URL gambar</option>
                        </select>
                        @error('source_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        @if ($editing)
                            <div class="mb-2">
                                <img class="rounded img-fluid" src="{{ $image->image_path ? asset('storage/'.$image->image_path) : $image->image_url }}" alt="{{ $image->title }}" style="max-height: 260px">
                            </div>
                        @endif
                        <div id="image-upload-field">
                            <label class="form-label" for="image">Berkas gambar</label>
                            <input class="form-control @error('image') is-invalid @enderror" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.gif,.webp">
                            <div class="form-hint">Format JPG, PNG, GIF, atau WebP; ukuran maksimal 2 MB. {{ $editing && $image->source_type === 'upload' ? 'Kosongkan untuk mempertahankan gambar saat ini.' : '' }}</div>
                            @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div id="image-url-field">
                            <label class="form-label" for="image_url">URL gambar</label>
                            <input class="form-control @error('image_url') is-invalid @enderror" id="image_url" name="image_url" type="url" value="{{ old('image_url', $image->image_url) }}" maxlength="1000" placeholder="https://...">
                            @error('image_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="caption">Keterangan</label>
                        <textarea class="form-control @error('caption') is-invalid @enderror" id="caption" name="caption" rows="3" maxlength="1000">{{ old('caption', $image->caption) }}</textarea>
                        @error('caption')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="sort_order">Urutan tampil</label>
                        <input class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order" type="number" min="0" max="1000000" value="{{ old('sort_order', $image->sort_order ?? 0) }}" required>
                        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $image->exists ? $image->is_active : true))>
                            <span class="form-check-label">Tampilkan pada portal publik</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Simpan foto</button>
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/galeri/{{ $album->id }}/foto">Kembali ke foto album</a>
            </div>
        </form>
    </section>
    <script>
        const sourceType = document.getElementById('source_type');
        const uploadField = document.getElementById('image-upload-field');
        const urlField = document.getElementById('image-url-field');
        const urlInput = document.getElementById('image_url');
        const updateSourceFields = () => {
            const useUrl = sourceType.value === 'url';
            uploadField.hidden = useUrl;
            urlField.hidden = !useUrl;
            urlInput.required = useUrl;
        };
        sourceType.addEventListener('change', updateSourceFields);
        updateSourceFields();
    </script>
@endsection
