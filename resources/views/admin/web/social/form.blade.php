@extends('layouts.admin')

@section('title', $editing ? 'Ubah media sosial' : 'Tambah media sosial')
@section('heading', $editing ? 'Ubah media sosial' : 'Tambah media sosial')

@section('content')
    <section class="card">
        <div class="card-header"><h2 class="card-title">Informasi media sosial</h2></div>
        <form method="POST" enctype="multipart/form-data" action="{{ $editing ? $adminPath.'/admin-web/media-sosial/'.$link->id : $adminPath.'/admin-web/media-sosial' }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required" for="name">Nama tampilan</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $link->name) }}" maxlength="80" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="platform">Platform</label>
                        <select class="form-select @error('platform') is-invalid @enderror" id="platform" name="platform" required>
                            @foreach ($platforms as $platform)
                                <option value="{{ $platform }}" @selected(old('platform', $link->platform) === $platform)>{{ $platform }}</option>
                            @endforeach
                        </select>
                        @error('platform')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label required" for="url">URL profil</label>
                        <input class="form-control @error('url') is-invalid @enderror" id="url" name="url" type="url" value="{{ old('url', $link->url) }}" maxlength="500" placeholder="https://..." required>
                        @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="sort_order">Urutan tampil</label>
                        <input class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order" type="number" min="0" max="1000000" value="{{ old('sort_order', $link->sort_order ?? 0) }}" required>
                        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="icon">Ikon (opsional, JPG/PNG/WebP, maks. 1 MB)</label>
                        <input class="form-control @error('icon') is-invalid @enderror" id="icon" name="icon" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        @error('icon')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($link->image_path)
                            <div class="d-flex align-items-center gap-3 mt-2">
                                <img src="{{ asset('storage/'.$link->image_path) }}" alt="" width="48" height="48" class="rounded-circle">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remove_icon" value="1">
                                    <span class="form-check-label">Hapus ikon saat menyimpan</span>
                                </label>
                            </div>
                        @endif
                    </div>
                    <div class="col-12">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $link->exists ? $link->is_active : true))>
                            <span class="form-check-label">Tampilkan pada portal publik</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-outline-secondary" href="{{ $adminPath }}/admin-web/media-sosial">Kembali</a>
            </div>
        </form>
    </section>
@endsection
